<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Events;

use Cable8mm\LaravelIap\Models\Purchase;

/** The subscription became active again (EL-017). */
final readonly class SubscriptionRecovered
{
    public function __construct(public Purchase $purchase) {}
}
