<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Events;

use Cable8mm\LaravelIap\Models\Purchase;

/** The status changed to on hold (EL-019). */
final readonly class SubscriptionPutOnHold
{
    public function __construct(public Purchase $purchase) {}
}
