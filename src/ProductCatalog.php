<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap;

use Cable8mm\LaravelIap\Enums\ProductType;
use Cable8mm\LaravelIap\Enums\Store;
use Illuminate\Contracts\Config\Repository;

final readonly class ProductCatalog
{
    public function __construct(private Repository $config) {}

    /**
     * Returns null when the product is not a Declared Product of the Store.
     */
    public function typeOf(Store $store, string $productId): ?ProductType
    {
        // Product IDs contain dots, so the ID is not part of the configuration key.
        $type = ((array) $this->config->get("iap.products.{$store->value}"))[$productId] ?? null;

        return is_string($type) ? ProductType::tryFrom($type) : null;
    }
}
