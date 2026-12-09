<?php

namespace App\Services\Finance;

use App\Contracts\Payments\PublisherEarningRecorder;
use App\Enums\EarningStatus;
use App\Exceptions\Payments\FulfillmentException;
use App\Models\PublisherEarning;
use Illuminate\Database\QueryException;

/**
 * Minimal canonical C-17A write operation (approved shared integration work).
 *
 * Publisher dashboard, withdrawal and availability policy stay with the finance
 * owner; this only records the pending earning inside the finalization transaction.
 */
final class RecordPublisherEarning implements PublisherEarningRecorder
{
    public function record(int $orderItemId, int $publisherProfileId, int $grossAmount, int $platformFeeAmount): array
    {
        if ($orderItemId < 1 || $publisherProfileId < 1 || $grossAmount < 0) {
            throw FulfillmentException::conflict('Invalid earning identities or amount.');
        }

        if ($platformFeeAmount < 0 || $platformFeeAmount > $grossAmount) {
            throw FulfillmentException::conflict('Platform fee is not a valid deduction for this order item.');
        }

        $netAmount = $grossAmount - $platformFeeAmount;

        if ($netAmount < 0) {
            throw FulfillmentException::conflict('Earning net amount cannot be negative.');
        }

        $existing = PublisherEarning::query()->where('order_item_id', $orderItemId)->first();

        if ($existing instanceof PublisherEarning) {
            return $this->existing($existing, $publisherProfileId, $grossAmount, $platformFeeAmount, $netAmount);
        }

        $earning = new PublisherEarning;
        $earning->publisher_profile_id = $publisherProfileId;
        $earning->order_item_id = $orderItemId;
        $earning->gross_amount = $grossAmount;
        $earning->platform_fee_amount = $platformFeeAmount;
        $earning->net_amount = $netAmount;
        $earning->status = EarningStatus::Pending;
        $earning->available_at = null;

        try {
            $earning->save();
        } catch (QueryException $exception) {
            if ((string) $exception->getCode() !== '23000') {
                throw $exception;
            }

            $existing = PublisherEarning::query()->where('order_item_id', $orderItemId)->first();

            if (! $existing instanceof PublisherEarning) {
                throw $exception;
            }

            return $this->existing($existing, $publisherProfileId, $grossAmount, $platformFeeAmount, $netAmount);
        }

        return ['earning_id' => (int) $earning->id, 'created' => true];
    }

    /**
     * @return array{earning_id: int, created: bool}
     */
    private function existing(PublisherEarning $earning, int $publisherProfileId, int $gross, int $fee, int $net): array
    {
        if ((int) $earning->publisher_profile_id !== $publisherProfileId
            || (int) $earning->gross_amount !== $gross
            || (int) $earning->platform_fee_amount !== $fee
            || (int) $earning->net_amount !== $net) {
            throw FulfillmentException::conflict('Existing earning does not match the purchase snapshot.');
        }

        return ['earning_id' => (int) $earning->id, 'created' => false];
    }
}
