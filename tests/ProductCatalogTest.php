<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Tests;

use Cable8mm\LaravelIap\Enums\ProductType;
use Cable8mm\LaravelIap\Enums\Store;
use Cable8mm\LaravelIap\ProductCatalog;

final class ProductCatalogTest extends TestCase
{
    public function test_a_product_is_declared_separately_for_each_store(): void
    {
        config()->set('iap.products', [
            'apple' => ['com.example.pro' => 'subscription', 'coins' => 'consumable'],
            'google' => ['com.example.pro' => 'non_consumable'],
        ]);
        $catalog = app(ProductCatalog::class);

        $this->assertSame(ProductType::Subscription, $catalog->typeOf(Store::Apple, 'com.example.pro'));
        $this->assertSame(ProductType::NonConsumable, $catalog->typeOf(Store::Google, 'com.example.pro'));
        $this->assertSame(ProductType::Consumable, $catalog->typeOf(Store::Apple, 'coins'));
        $this->assertNull($catalog->typeOf(Store::Google, 'coins'));
    }

    public function test_a_product_without_a_valid_product_type_is_not_declared(): void
    {
        config()->set('iap.products', ['google' => ['coins' => 'coin', 'gems' => null]]);
        $catalog = app(ProductCatalog::class);

        $this->assertNull($catalog->typeOf(Store::Google, 'coins'));
        $this->assertNull($catalog->typeOf(Store::Google, 'gems'));
        $this->assertNull($catalog->typeOf(Store::Apple, 'coins'));
    }
}
