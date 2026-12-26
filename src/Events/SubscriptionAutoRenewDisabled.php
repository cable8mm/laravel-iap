<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Events;

use Cable8mm\LaravelIap\Models\Purchase;

/** Automatic renewal was turned off (EL-021). */
final readonly class SubscriptionAutoRenewDisabled
{
    public function __construct(public Purchase $purchase) {}
}
