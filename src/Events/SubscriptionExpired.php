<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Events;

use Cable8mm\LaravelIap\Models\Purchase;

/** The status changed to expired (EL-024). */
final readonly class SubscriptionExpired
{
    public function __construct(public Purchase $purchase) {}
}
