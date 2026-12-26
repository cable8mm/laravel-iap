<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Events;

use Cable8mm\LaravelIap\Models\Purchase;

/** The expiry moved later while active (EL-016). */
final readonly class SubscriptionRenewed
{
    public function __construct(public Purchase $purchase) {}
}
