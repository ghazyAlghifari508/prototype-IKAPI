<?php

namespace App\Contracts\Payments;

/**
 * C-13 canonical internal entitlement grant provider.
 *
 * Implementations participate in the caller's transaction and must not commit
 * independently. Ownership: library domain (Devina), invoked only inside the
 * verified payment finalization transaction.
 */
interface EntitlementGranter
{
    /**
     * @return array{entitlement_id: int, created: bool}
     */
    public function grant(int $userId, int $bookId, int $orderItemId): array;
}
