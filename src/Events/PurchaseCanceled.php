<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Events;

use Cable8mm\LaravelIap\Models\Purchase;

/** The status changed to canceled (EL-012). */
final readonly class PurchaseCanceled
{
    public function __construct(public Purchase $purchase) {}
}
