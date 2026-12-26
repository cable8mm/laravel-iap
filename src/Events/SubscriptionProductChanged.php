<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Events;

use Cable8mm\LaravelIap\Models\Purchase;

/** The product of a subscription changed (EL-023). */
final readonly class SubscriptionProductChanged
{
    public function __construct(public Purchase $purchase, public string $previousProductId) {}
}
