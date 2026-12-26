<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Enums;

enum EventType: string
{
    case PurchasePending = 'purchase_pending';
    case PurchaseCompleted = 'purchase_completed';
    case PurchaseCanceled = 'purchase_canceled';
    case PurchaseRefunded = 'purchase_refunded';
    case RefundReversed = 'refund_reversed';
    case PurchaseRevoked = 'purchase_revoked';
    case SubscriptionRenewed = 'subscription_renewed';
    case SubscriptionRecovered = 'subscription_recovered';
    case SubscriptionEnteredGracePeriod = 'subscription_entered_grace_period';
    case SubscriptionPutOnHold = 'subscription_put_on_hold';
    case SubscriptionPaused = 'subscription_paused';
    case SubscriptionAutoRenewDisabled = 'subscription_auto_renew_disabled';
    case SubscriptionAutoRenewEnabled = 'subscription_auto_renew_enabled';
    case SubscriptionProductChanged = 'subscription_product_changed';
    case SubscriptionExpired = 'subscription_expired';
}
