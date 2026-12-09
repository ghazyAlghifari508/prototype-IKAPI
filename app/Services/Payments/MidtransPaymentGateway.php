<?php

namespace App\Services\Payments;

use App\Contracts\Payments\PaymentGateway;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\Payments\PaymentGatewayException;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Midtrans Snap Sandbox adapter (C-10, G3).
 *
 * Sandbox-only. Uses the Laravel HTTP client, Basic Auth with the Server Key,
 * the Signature Secret Key for notification verification, and never persists
 * payment attempts or changes financial state.
 */
final class MidtransPaymentGateway implements PaymentGateway
{
    /** @var array<string, string> IKAPI method => Snap enabled_payments identifier */
    public const METHOD_MAP = [
        'va_bca' => 'bca_va',
        'va_bni' => 'bni_va',
        'va_bri' => 'bri_va',
        'va_mandiri' => 'echannel',
        'qris' => 'other_qris',
        'shopeepay' => 'shopeepay',
        'credit_card' => 'credit_card',
    ];

    private const SANDBOX_SNAP_HOST = 'app.sandbox.midtrans.com';

    private const MAX_REFERENCE_LENGTH = 50;

    /**
     * @param  array<string, mixed>  $config  services.midtrans configuration
     */
    public function __construct(private readonly array $config) {}

    public function initiate(Order $order, string $merchantReference, string $method): GatewayInitiation
    {
        $this->assertConfigured();
        $this->assertOrderPayable($order);
        $this->assertReference($merchantReference);

        $snapMethod = self::METHOD_MAP[$method] ?? null;

        if ($snapMethod === null) {
            throw PaymentGatewayException::invalidMethod($method);
        }

        $payload = [
            'transaction_details' => [
                'order_id' => $merchantReference,
                'gross_amount' => (int) $order->total,
            ],
            'enabled_payments' => [$snapMethod],
        ];

        $itemDetails = $this->itemDetails($order);

        if ($itemDetails !== null) {
            $payload['item_details'] = $itemDetails;
        }

        $response = $this->send(fn (): Response => Http::withBasicAuth((string) $this->config['server_key'], '')
            ->acceptJson()
            ->asJson()
            ->connectTimeout((int) ($this->config['connect_timeout'] ?? 5))
            ->timeout((int) ($this->config['timeout'] ?? 15))
            ->post($this->snapBaseUrl().'/snap/v1/transactions', $payload));

        $this->assertHttpSuccess($response, initiation: true);

        $json = $response->json();

        if (! is_array($json)) {
            throw PaymentGatewayException::invalidResponse('Provider returned a non-JSON response.');
        }

        $token = $json['token'] ?? null;
        $redirectUrl = $json['redirect_url'] ?? null;

        if (! is_string($token) || trim($token) === '') {
            throw PaymentGatewayException::invalidResponse('Snap response did not include a token.');
        }

        if (! is_string($redirectUrl) || ! $this->isAllowedRedirectUrl($redirectUrl)) {
            throw PaymentGatewayException::invalidResponse('Snap response redirect URL is missing or untrusted.');
        }

        return new GatewayInitiation(
            merchantReference: $merchantReference,
            token: $token,
            redirectUrl: $redirectUrl,
        );
    }

    public function fetchStatus(string $merchantReference): GatewayStatus
    {
        $this->assertConfigured();
        $this->assertReference($merchantReference);

        $response = $this->send(fn (): Response => Http::withBasicAuth((string) $this->config['server_key'], '')
            ->acceptJson()
            ->connectTimeout((int) ($this->config['connect_timeout'] ?? 5))
            ->timeout((int) ($this->config['timeout'] ?? 15))
            ->get($this->apiBaseUrl().'/v2/'.rawurlencode($merchantReference).'/status'));

        if ($response->status() === 404) {
            throw PaymentGatewayException::statusNotFound($merchantReference);
        }

        $this->assertHttpSuccess($response, initiation: false);

        $json = $response->json();

        if (! is_array($json)) {
            throw PaymentGatewayException::invalidResponse('Provider returned a non-JSON status response.');
        }

        $providerStatusCode = $this->optionalString($json['status_code'] ?? null);

        if ($providerStatusCode === '404' && ! isset($json['transaction_status'])) {
            throw PaymentGatewayException::statusNotFound($merchantReference);
        }

        $responseOrderId = $json['order_id'] ?? null;

        if (! is_string($responseOrderId) || $responseOrderId !== $merchantReference) {
            throw PaymentGatewayException::invalidResponse('Provider status response reference does not match the requested reference.');
        }

        $rawStatus = $json['transaction_status'] ?? null;

        if (! is_string($rawStatus) || $rawStatus === '') {
            throw PaymentGatewayException::invalidResponse('Provider status response has no transaction_status.');
        }

        $grossAmount = $this->parseExactAmount($json['gross_amount'] ?? null);
        $fraudStatus = $this->optionalString($json['fraud_status'] ?? null);
        $statusCode = $providerStatusCode;
        $paymentType = $this->optionalString($json['payment_type'] ?? null);
        $transactionId = $this->optionalString($json['transaction_id'] ?? null);

        return new GatewayStatus(
            merchantReference: $merchantReference,
            gatewayTransactionId: $transactionId,
            rawStatus: $rawStatus,
            normalizedStatus: $this->normalizeStatus($rawStatus, $fraudStatus),
            grossAmount: $grossAmount,
            fraudStatus: $fraudStatus,
            statusCode: $statusCode,
            paymentType: $paymentType,
            paidAt: $this->parseOptionalTimestamp($json['settlement_time'] ?? null),
            expiresAt: $this->parseOptionalTimestamp($json['expiry_time'] ?? null),
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function verifyNotification(array $payload): VerifiedNotification
    {
        $secret = trim((string) ($this->config['signature_secret_key'] ?? ''));

        if ($secret === '') {
            throw PaymentGatewayException::configuration('MIDTRANS_SIGNATURE_SECRET_KEY is not configured.');
        }

        $orderId = $this->requiredString($payload['order_id'] ?? null);
        $statusCode = $this->requiredString($payload['status_code'] ?? null);
        $grossAmount = $this->requiredString($payload['gross_amount'] ?? null);
        $signature = $this->requiredString($payload['signature_key'] ?? null);
        $transactionStatus = $this->requiredString($payload['transaction_status'] ?? null);

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$secret);

        return new VerifiedNotification(
            valid: hash_equals($expected, strtolower($signature)),
            orderId: $orderId,
            statusCode: $statusCode,
            grossAmount: $grossAmount,
            transactionStatus: $transactionStatus,
            fraudStatus: $this->optionalString($payload['fraud_status'] ?? null),
            paymentType: $this->optionalString($payload['payment_type'] ?? null),
        );
    }

    /**
     * @param  callable(): Response  $request
     */
    private function send(callable $request): Response
    {
        try {
            return $request();
        } catch (ConnectionException) {
            throw PaymentGatewayException::unknownOutcome('Provider connection failed or timed out.');
        }
    }

    private function assertConfigured(): void
    {
        if (filter_var($this->config['is_production'] ?? false, FILTER_VALIDATE_BOOL)) {
            throw PaymentGatewayException::productionBlocked();
        }

        if (trim((string) ($this->config['server_key'] ?? '')) === '') {
            throw PaymentGatewayException::configuration('MIDTRANS_SERVER_KEY is not configured.');
        }
    }

    private function assertOrderPayable(Order $order): void
    {
        if ($order->status !== OrderStatus::AwaitingPayment) {
            throw PaymentGatewayException::invalidOrder('Order is not awaiting payment.');
        }

        if (! $order->exists) {
            throw PaymentGatewayException::invalidOrder('Order must be persisted before payment initiation.');
        }

        if (strtoupper((string) $order->currency) !== 'IDR') {
            throw PaymentGatewayException::invalidAmount('Only IDR orders are supported.');
        }

        $total = (int) $order->total;

        if ($total <= 0 || $total > 4294967295) {
            throw PaymentGatewayException::invalidAmount('Order total is not a valid positive IDR amount.');
        }

        if ($order->payment_expires_at !== null && CarbonImmutable::parse((string) $order->payment_expires_at)->isPast()) {
            throw PaymentGatewayException::invalidOrder('Order payment deadline has passed.');
        }
    }

    private function assertReference(string $reference): void
    {
        if ($reference === ''
            || strlen($reference) > self::MAX_REFERENCE_LENGTH
            || preg_match('/^[A-Za-z0-9._-]+$/', $reference) !== 1) {
            throw PaymentGatewayException::invalidReference();
        }
    }

    private function assertHttpSuccess(Response $response, bool $initiation): void
    {
        $status = $response->status();

        if ($status >= 200 && $status < 300) {
            return;
        }

        $details = ['http_status' => $status];

        $providerStatus = $response->json('status_code');

        if (is_scalar($providerStatus)) {
            $details['provider_status_code'] = (string) $providerStatus;
        }

        match (true) {
            $status === 401 => throw PaymentGatewayException::make('authentication_failed', 'Provider rejected the API credentials.', $details),
            $status === 403 => throw PaymentGatewayException::make('permission_denied', 'Provider key lacks the required permission.', $details),
            $status === 406 && $initiation => throw PaymentGatewayException::make('duplicate_reference', 'Provider already knows this reference; reconcile before retrying.', $details),
            $status === 429 => throw PaymentGatewayException::make('rate_limited', 'Provider rate limit reached.', $details),
            $status >= 500 => throw PaymentGatewayException::make('provider_unavailable', 'Provider is unavailable; outcome may be unknown.', $details),
            default => throw PaymentGatewayException::invalidResponse('Provider rejected the request.', $details),
        };
    }

    /**
     * @return list<array{id: string, price: int, quantity: int, name: string}>|null
     */
    private function itemDetails(Order $order): ?array
    {
        $orderItems = $order->items()->get();
        $details = [];
        $sum = 0;

        foreach ($orderItems as $item) {
            $quantity = (int) $item->quantity;
            $subtotal = (int) $item->subtotal;

            if ($quantity < 1 || $subtotal % $quantity !== 0) {
                return null;
            }

            $price = intdiv($subtotal, $quantity);
            $sum += $price * $quantity;

            $details[] = [
                'id' => (string) $item->book_id,
                'price' => $price,
                'quantity' => $quantity,
                'name' => mb_substr((string) $item->book_title, 0, 50),
            ];
        }

        return $sum === (int) $order->total ? $details : null;
    }

    private function normalizeStatus(string $rawStatus, ?string $fraudStatus): ?PaymentStatus
    {
        return match ($rawStatus) {
            'pending' => PaymentStatus::Pending,
            'settlement' => PaymentStatus::Paid,
            'capture' => $fraudStatus === 'accept' ? PaymentStatus::Paid : null,
            'deny' => PaymentStatus::Failed,
            'failure' => PaymentStatus::Failed,
            'cancel' => PaymentStatus::Cancelled,
            'expire' => PaymentStatus::Expired,
            default => null,
        };
    }

    private function parseExactAmount(mixed $value): int
    {
        if (is_int($value)) {
            if ($value < 0) {
                throw PaymentGatewayException::invalidResponse('Provider returned a negative amount.');
            }

            return $value;
        }

        if (! is_string($value) || preg_match('/^\d+(\.0+)?$/', $value) !== 1) {
            throw PaymentGatewayException::invalidResponse('Provider returned a malformed monetary amount.');
        }

        $integer = (int) strtok($value, '.');

        if ($integer < 0 || $integer > 4294967295) {
            throw PaymentGatewayException::invalidResponse('Provider amount is out of range.');
        }

        return $integer;
    }

    private function parseOptionalTimestamp(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    private function optionalString(mixed $value): ?string
    {
        return is_scalar($value) && (string) $value !== '' ? (string) $value : null;
    }

    /**
     * @throws PaymentGatewayException
     */
    private function requiredString(mixed $value): string
    {
        if (! is_scalar($value) || trim((string) $value) === '') {
            throw PaymentGatewayException::invalidNotification('Notification payload is missing required fields.');
        }

        return (string) $value;
    }

    private function isAllowedRedirectUrl(string $url): bool
    {
        $parts = parse_url($url);

        return is_array($parts)
            && ($parts['scheme'] ?? null) === 'https'
            && ($parts['host'] ?? null) === self::SANDBOX_SNAP_HOST;
    }

    private function snapBaseUrl(): string
    {
        return rtrim((string) ($this->config['snap_base_url'] ?? 'https://app.sandbox.midtrans.com'), '/');
    }

    private function apiBaseUrl(): string
    {
        return rtrim((string) ($this->config['api_base_url'] ?? 'https://api.sandbox.midtrans.com'), '/');
    }
}
