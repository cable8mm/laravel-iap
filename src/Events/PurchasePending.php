<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Events;

use Cable8mm\LaravelIap\Models\Purchase;

/** A Purchase was recorded as pending (EL-010). */
final readonly class PurchasePending
{
    public function __construct(public Purchase $purchase) {}
}
