<?php

namespace App\Console\Commands;

use App\Enums\PaymentStatus;
use App\Exceptions\Payments\PaymentGatewayException;
use App\Models\Payment;
use App\Services\Payments\RefreshPaymentStatus;
use Illuminate\Console\Command;

class ReconcilePayments extends Command
{
    protected $signature = 'payments:reconcile {--payment= : Specific payment id}';

    protected $description = 'Reconcile provider-initiated pending payments with Midtrans Sandbox status evidence.';

    public function handle(RefreshPaymentStatus $refresh): int
    {
        $paymentId = $this->option('payment');

        if ($paymentId !== null) {
            $payment = Payment::query()->find((int) $paymentId);

            if ($payment === null) {
                $this->error('Payment not found.');

                return self::FAILURE;
            }

            return $this->reconcileOne($refresh, $payment);
        }

        $candidates = Payment::query()
            ->where('provider', 'midtrans')
            ->where('status', PaymentStatus::Pending)
            ->where('merchant_reference', 'like', '%-P__')
            ->orderBy('id')
            ->limit(20)
            ->get();

        $count = 0;

        foreach ($candidates as $payment) {
            $count++;
            $this->reconcileOne($refresh, $payment);
        }

        $this->info("Reconciled {$count} provider-initiated payment(s).");

        return self::SUCCESS;
    }

    private function reconcileOne(RefreshPaymentStatus $refresh, Payment $payment): int
    {
        if (preg_match('/-P\d{2}$/', (string) $payment->merchant_reference) !== 1) {
            $this->warn("Payment {$payment->id} is not provider-initiated; skipped.");

            return self::SUCCESS;
        }

        try {
            $outcome = $refresh->refresh($payment);
            $this->info("Payment {$payment->id} ({$payment->merchant_reference}): {$outcome['outcome']}");

            return self::SUCCESS;
        } catch (PaymentGatewayException $exception) {
            $this->warn("Payment {$payment->id} ({$payment->merchant_reference}): {$exception->errorCode}");

            return self::SUCCESS;
        }
    }
}
