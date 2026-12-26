<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Events;

use Cable8mm\LaravelIap\Models\Purchase;

/** The Store reversed an earlier refund (EL-014). */
final readonly class RefundReversed
{
    public function __construct(public Purchase $purchase) {}
}
