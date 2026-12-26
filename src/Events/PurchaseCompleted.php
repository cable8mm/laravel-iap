<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Events;

use Cable8mm\LaravelIap\Models\Purchase;

/** Payment completed (EL-011). */
final readonly class PurchaseCompleted
{
    public function __construct(public Purchase $purchase) {}
}
