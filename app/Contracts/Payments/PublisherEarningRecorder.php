<?php

namespace App\Contracts\Payments;

/**
 * C-17A canonical internal publisher-earning recording provider.
 *
 * Implementations participate in the caller's transaction and must not commit
 * independently. Ownership: finance domain (Dimas), invoked only inside the
 * verified payment finalization transaction.
 */
interface PublisherEarningRecorder
{
    /**
     * @return array{earning_id: int, created: bool}
     */
    public function record(int $orderItemId, int $publisherProfileId, int $grossAmount, int $platformFeeAmount): array;
}
