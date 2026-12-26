<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Events;

use Cable8mm\LaravelIap\Models\Purchase;

/** Automatic renewal was turned on (EL-022). */
final readonly class SubscriptionAutoRenewEnabled
{
    public function __construct(public Purchase $purchase) {}
}
