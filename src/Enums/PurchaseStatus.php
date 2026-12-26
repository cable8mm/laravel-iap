<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Enums;

enum PurchaseStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case GracePeriod = 'grace_period';
    case OnHold = 'on_hold';
    case Paused = 'paused';
    case Expired = 'expired';
    case Canceled = 'canceled';
    case Refunded = 'refunded';
    case Revoked = 'revoked';

    public function isEntitled(): bool
    {
        return $this === self::Active || $this === self::GracePeriod;
    }
}
