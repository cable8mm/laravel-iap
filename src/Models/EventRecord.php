<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Models;

use Cable8mm\LaravelIap\Casts\UtcDateTime;
use Cable8mm\LaravelIap\Enums\EventType;
use Cable8mm\LaravelIap\Events;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * An event of one Purchase, kept until it is handed to the Host Application.
 *
 * @property int $id
 * @property int $purchase_id
 * @property EventType $type
 * @property array<string, mixed> $purchase
 * @property int|null $refunded_units
 * @property string|null $previous_product_id
 * @property CarbonImmutable|null $delivered_at
 */
final class EventRecord extends Model
{
    protected $table = 'iap_event_records';

    protected $guarded = [];

    protected $hidden = ['purchase'];

    /**
     * Store an event with the Purchase as it is now. Call inside the transaction of the change.
     */
    public static function capture(
        Purchase $purchase,
        EventType $type,
        ?int $refundedUnits = null,
        ?string $previousProductId = null,
    ): self {
        if (($type === EventType::PurchaseRefunded) !== ($refundedUnits !== null)) {
            throw new InvalidArgumentException('Refunded units belong to the refund event.');
        }

        if (($type === EventType::SubscriptionProductChanged) !== ($previousProductId !== null)) {
            throw new InvalidArgumentException('The previous product ID belongs to the product change event.');
        }

        return self::query()->create([
            'purchase_id' => $purchase->id,
            'type' => $type,
            // Read back, so that column defaults are part of the copy.
            'purchase' => $purchase->newQuery()->findOrFail($purchase->id)->getAttributes(),
            'refunded_units' => $refundedUnits,
            'previous_product_id' => $previousProductId,
        ]);
    }

    public function toEvent(): object
    {
        $purchase = (new Purchase)->newFromBuilder($this->purchase);

        return match ($this->type) {
            EventType::PurchasePending => new Events\PurchasePending($purchase),
            EventType::PurchaseCompleted => new Events\PurchaseCompleted($purchase),
            EventType::PurchaseCanceled => new Events\PurchaseCanceled($purchase),
            EventType::PurchaseRefunded => new Events\PurchaseRefunded($purchase, (int) $this->refunded_units),
            EventType::RefundReversed => new Events\RefundReversed($purchase),
            EventType::PurchaseRevoked => new Events\PurchaseRevoked($purchase),
            EventType::SubscriptionRenewed => new Events\SubscriptionRenewed($purchase),
            EventType::SubscriptionRecovered => new Events\SubscriptionRecovered($purchase),
            EventType::SubscriptionEnteredGracePeriod => new Events\SubscriptionEnteredGracePeriod($purchase),
            EventType::SubscriptionPutOnHold => new Events\SubscriptionPutOnHold($purchase),
            EventType::SubscriptionPaused => new Events\SubscriptionPaused($purchase),
            EventType::SubscriptionAutoRenewDisabled => new Events\SubscriptionAutoRenewDisabled($purchase),
            EventType::SubscriptionAutoRenewEnabled => new Events\SubscriptionAutoRenewEnabled($purchase),
            EventType::SubscriptionProductChanged => new Events\SubscriptionProductChanged($purchase, (string) $this->previous_product_id),
            EventType::SubscriptionExpired => new Events\SubscriptionExpired($purchase),
        };
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'purchase_id' => 'integer',
            'type' => EventType::class,
            'purchase' => 'array',
            'refunded_units' => 'integer',
            'delivered_at' => UtcDateTime::class,
        ];
    }
}
