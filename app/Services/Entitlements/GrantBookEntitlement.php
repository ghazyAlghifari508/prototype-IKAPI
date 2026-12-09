<?php

namespace App\Services\Entitlements;

use App\Contracts\Payments\EntitlementGranter;
use App\Enums\EntitlementStatus;
use App\Exceptions\Payments\FulfillmentException;
use App\Models\BookEntitlement;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;

/**
 * Minimal canonical C-13 write operation (approved shared integration work).
 *
 * Library UI and reader delivery stay with the library owner; this only records
 * the buyer's access row inside the finalization transaction.
 */
final class GrantBookEntitlement implements EntitlementGranter
{
    public function grant(int $userId, int $bookId, int $orderItemId): array
    {
        if ($userId < 1 || $bookId < 1 || $orderItemId < 1) {
            throw FulfillmentException::conflict('Invalid entitlement identities.');
        }

        $existing = BookEntitlement::query()
            ->where('user_id', $userId)
            ->where('book_id', $bookId)
            ->first();

        if ($existing instanceof BookEntitlement) {
            return $this->existing($existing);
        }

        $entitlement = new BookEntitlement;
        $entitlement->user_id = $userId;
        $entitlement->book_id = $bookId;
        $entitlement->order_item_id = $orderItemId;
        $entitlement->status = EntitlementStatus::Active->value;
        $entitlement->granted_at = CarbonImmutable::now();

        try {
            $entitlement->save();
        } catch (QueryException $exception) {
            if ((string) $exception->getCode() !== '23000') {
                throw $exception;
            }

            $existing = BookEntitlement::query()
                ->where('user_id', $userId)
                ->where('book_id', $bookId)
                ->first();

            if (! $existing instanceof BookEntitlement) {
                throw $exception;
            }

            return $this->existing($existing);
        }

        return ['entitlement_id' => (int) $entitlement->id, 'created' => true];
    }

    /**
     * @return array{entitlement_id: int, created: bool}
     */
    private function existing(BookEntitlement $entitlement): array
    {
        $status = $entitlement->getAttribute('status');

        if (! ($status === EntitlementStatus::Active || $status === EntitlementStatus::Active->value)) {
            throw FulfillmentException::conflict('Entitlement exists but is not active.');
        }

        return ['entitlement_id' => (int) $entitlement->id, 'created' => false];
    }
}
