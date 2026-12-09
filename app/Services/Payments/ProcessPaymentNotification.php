<?php

namespace App\Services\Payments;

use App\Contracts\Payments\PaymentGateway;
use App\Exceptions\Payments\FulfillmentException;
use App\Exceptions\Payments\PaymentGatewayException;
use App\Models\Payment;
use App\Models\PaymentNotification;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * C-11 notification processing (G5).
 *
 * Verifies the signature, fetches authoritative Status API evidence, persists
 * a deduplicated notification, and applies only non-paid transitions. Verified
 * success stays deferred for G6.
 */
final class ProcessPaymentNotification
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly SynchronizePaymentStatus $synchronizer,
        private readonly FinalizeVerifiedPayment $finalizer,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array{status: int, body: array<string, mixed>, outcome: string}
     */
    public function handle(array $payload): array
    {
        $required = ['order_id', 'status_code', 'gross_amount', 'signature_key', 'transaction_status'];

        foreach ($required as $field) {
            if (! isset($payload[$field]) || ! is_scalar($payload[$field]) || trim((string) $payload[$field]) === '') {
                return $this->response(400, 'invalid_payload', 'Payload notifikasi tidak lengkap.');
            }
        }

        $merchantReference = (string) $payload['order_id'];
        $grossAmount = $this->parseAmount((string) $payload['gross_amount']);

        if ($grossAmount === null) {
            return $this->response(400, 'invalid_payload', 'Nominal notifikasi tidak valid.');
        }

        try {
            $verified = $this->gateway->verifyNotification($payload);
        } catch (PaymentGatewayException $exception) {
            return $exception->errorCode === 'configuration_error'
                ? $this->response(503, 'configuration_error', 'Verifikasi notifikasi belum dikonfigurasi.')
                : $this->response(400, 'invalid_payload', 'Payload notifikasi tidak valid.');
        }

        if (! $verified->valid) {
            Log::warning('midtrans.notification.invalid_signature', ['merchant_reference' => $merchantReference]);

            return $this->response(401, 'invalid_signature', 'Signature notifikasi tidak valid.');
        }

        $digest = self::digest($payload);

        $existing = PaymentNotification::query()->where('payload_hash', $digest)->first();

        if ($existing instanceof PaymentNotification) {
            return $this->duplicateResponse($existing);
        }

        $payment = Payment::query()
            ->where('provider', 'midtrans')
            ->where('merchant_reference', $merchantReference)
            ->first();

        if (! $payment instanceof Payment) {
            $this->record($digest, $payload, $grossAmount, null, 'ignored');

            return $this->response(200, 'ignored', 'Notifikasi untuk referensi yang tidak dikenal dicatat.');
        }

        try {
            $status = $this->gateway->fetchStatus($merchantReference);
        } catch (PaymentGatewayException $exception) {
            $this->record($digest, $payload, $grossAmount, $payment->id, null);

            return $this->response(503, 'verification_pending', 'Verifikasi status provider belum tersedia.');
        }

        $providerTransactionId = $status->gatewayTransactionId;
        $notificationTransactionId = isset($payload['transaction_id']) && is_scalar($payload['transaction_id'])
            ? (string) $payload['transaction_id']
            : null;

        if ($notificationTransactionId !== null && $providerTransactionId !== null && $notificationTransactionId !== $providerTransactionId) {
            $this->record($digest, $payload, $grossAmount, $payment->id, 'rejected');

            return $this->response(200, 'rejected', 'Identitas transaksi provider tidak konsisten.');
        }

        if ($status->merchantReference !== $merchantReference || $status->grossAmount !== $grossAmount) {
            $this->record($digest, $payload, $grossAmount, $payment->id, 'rejected');

            return $this->response(200, 'rejected', 'Referensi atau nominal provider tidak sesuai.');
        }

        try {
            $result = DB::transaction(function () use ($digest, $payload, $grossAmount, $payment, $status): array {
                $outcome = $this->synchronizer->sync($payment, $status);

                $processingResult = match ($outcome['outcome']) {
                    'deferred_success' => null,
                    'late_success_conflict', 'rejected' => 'rejected',
                    'ignored' => 'ignored',
                    default => 'accepted',
                };

                $this->record($digest, $payload, $grossAmount, $payment->id, $processingResult);

                if ($outcome['outcome'] === 'deferred_success') {
                    try {
                        $finalization = $this->finalizer->execute($payment, $status);

                        return [
                            'outcome' => 'finalized',
                            'deferred' => false,
                            'transitioned' => true,
                            'finalization' => $finalization,
                        ];
                    } catch (FulfillmentException) {
                        return $outcome;
                    }
                }

                return $outcome;
            }, attempts: 1);
        } catch (QueryException $exception) {
            if ((string) $exception->getCode() !== '23000') {
                throw $exception;
            }

            $existing = PaymentNotification::query()->where('payload_hash', $digest)->first();

            if ($existing instanceof PaymentNotification) {
                return $this->duplicateResponse($existing);
            }

            throw $exception;
        } catch (PaymentGatewayException $exception) {
            $this->record($digest, $payload, $grossAmount, $payment->id, 'rejected');

            return $this->response(200, 'rejected', 'Verifikasi lokal gagal: referensi, nominal, atau transaksi tidak konsisten.');
        }

        if ($result['outcome'] === 'finalized') {
            return $this->response(200, 'finalized', 'Pembayaran berhasil diverifikasi dan pesanan telah diselesaikan.');
        }

        if ($result['outcome'] === 'deferred_success') {
            return $this->response(503, 'awaiting_finalization', 'Pembayaran terverifikasi dan menunggu penyelesaian pesanan.');
        }

        if ($result['outcome'] === 'late_success_conflict') {
            return $this->response(200, 'rejected', 'Pembayaran sukses diterima setelah status lokal berakhir; perlu rekonsiliasi.');
        }

        return $this->response(200, $result['outcome'], 'Notifikasi diproses.');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function digest(array $payload): string
    {
        $canonical = [
            'order_id' => (string) ($payload['order_id'] ?? ''),
            'transaction_id' => (string) ($payload['transaction_id'] ?? ''),
            'transaction_status' => (string) ($payload['transaction_status'] ?? ''),
            'status_code' => (string) ($payload['status_code'] ?? ''),
            'gross_amount' => (string) ($payload['gross_amount'] ?? ''),
            'fraud_status' => (string) ($payload['fraud_status'] ?? ''),
            'payment_type' => (string) ($payload['payment_type'] ?? ''),
        ];

        ksort($canonical);

        return hash('sha256', json_encode($canonical, JSON_UNESCAPED_SLASHES) ?: '');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function record(string $digest, array $payload, int $grossAmount, ?int $paymentId, ?string $result): void
    {
        PaymentNotification::query()->create([
            'payment_id' => $paymentId,
            'provider' => 'midtrans',
            'merchant_reference' => (string) $payload['order_id'],
            'gateway_status' => (string) $payload['transaction_status'],
            'gross_amount' => $grossAmount,
            'payload_hash' => $digest,
            'signature_verified' => true,
            'processing_result' => $result,
            'processed_at' => $result === null ? null : now(),
        ]);
    }

    /**
     * @return array{status: int, body: array<string, mixed>, outcome: string}
     */
    private function duplicateResponse(PaymentNotification $notification): array
    {
        if ($notification->processing_result === null) {
            return $this->response(503, 'awaiting_finalization', 'Notifikasi sebelumnya masih menunggu penyelesaian.');
        }

        return $this->response(200, 'duplicate', 'Notifikasi sudah diproses.');
    }

    /**
     * @return array{status: int, body: array<string, mixed>, outcome: string}
     */
    private function response(int $status, string $outcome, string $message): array
    {
        return [
            'status' => $status,
            'body' => ['ok' => $status < 400, 'outcome' => $outcome, 'message' => $message],
            'outcome' => $outcome,
        ];
    }

    private function parseAmount(string $value): ?int
    {
        if (preg_match('/^\d+(\.0+)?$/', $value) !== 1) {
            return null;
        }

        $integer = (int) strtok($value, '.');

        return $integer >= 0 && $integer <= 4294967295 ? $integer : null;
    }
}
