<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Events;

use Cable8mm\LaravelIap\Models\Purchase;

/** More units were refunded, or the status changed to refunded (EL-013). */
final readonly class PurchaseRefunded
{
    public function __construct(public Purchase $purchase, public int $refundedUnits) {}
}
