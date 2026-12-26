<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Events;

use Cable8mm\LaravelIap\Models\Purchase;

/** The status changed to revoked (EL-015). */
final readonly class PurchaseRevoked
{
    public function __construct(public Purchase $purchase) {}
}
