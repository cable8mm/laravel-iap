<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Events;

use Cable8mm\LaravelIap\Models\Purchase;

/** The status changed to paused (EL-020). */
final readonly class SubscriptionPaused
{
    public function __construct(public Purchase $purchase) {}
}
