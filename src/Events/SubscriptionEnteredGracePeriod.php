<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Events;

use Cable8mm\LaravelIap\Models\Purchase;

/** The status changed to grace period (EL-018). */
final readonly class SubscriptionEnteredGracePeriod
{
    public function __construct(public Purchase $purchase) {}
}
