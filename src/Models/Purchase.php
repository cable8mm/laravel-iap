<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Models;

use Cable8mm\LaravelIap\Casts\UtcDateTime;
use Cable8mm\LaravelIap\Enums\Environment;
use Cable8mm\LaravelIap\Enums\ProductType;
use Cable8mm\LaravelIap\Enums\PurchaseStatus;
use Cable8mm\LaravelIap\Enums\Store;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int $id
 * @property Store $store
 * @property Environment $environment
 * @property string $product_id
 * @property ProductType $product_type
 * @property PurchaseStatus $status
 * @property-read bool $entitled
 * @property int $quantity
 * @property int $refunded_quantity
 * @property bool $finished
 * @property CarbonImmutable $purchased_at
 * @property CarbonImmutable|null $expires_at
 * @property bool|null $auto_renews
 * @property-read null $refund_url
 */
final class Purchase extends Model
{
    protected $table = 'iap_purchases';

    /**
     * Only these fields leave the application when a Purchase is serialized.
     *
     * @var list<string>
     */
    protected $visible = [
        'id',
        'store',
        'environment',
        'product_id',
        'product_type',
        'status',
        'entitled',
        'quantity',
        'refunded_quantity',
        'finished',
        'purchased_at',
        'expires_at',
        'auto_renews',
        'refund_url',
    ];

    /**
     * @var list<string>
     */
    protected $appends = ['entitled', 'refund_url'];

    /**
     * @return MorphTo<Model, $this>
     */
    public function customer(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'store' => Store::class,
            'environment' => Environment::class,
            'product_type' => ProductType::class,
            'status' => PurchaseStatus::class,
            'quantity' => 'integer',
            'refunded_quantity' => 'integer',
            'finished' => 'boolean',
            'purchased_at' => UtcDateTime::class,
            'expires_at' => UtcDateTime::class,
            'auto_renews' => 'boolean',
        ];
    }

    /**
     * @return Attribute<bool, never>
     */
    protected function entitled(): Attribute
    {
        return Attribute::get(fn (): bool => $this->status->isEntitled());
    }

    /**
     * Always null until the refund request pages of the Stores are verified (T-008, T-024).
     *
     * @return Attribute<null, never>
     */
    protected function refundUrl(): Attribute
    {
        return Attribute::get(fn (): null => null);
    }
}
