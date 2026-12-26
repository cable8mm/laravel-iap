<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Tests;

use Illuminate\Foundation\Auth\User;
use PHPUnit\Framework\Attributes\DataProvider;

final class SubmitPurchaseTest extends TestCase
{
    private const array GOOGLE = ['store' => 'google', 'product_id' => 'coins', 'purchase_token' => 'token'];

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('iap.products', ['apple' => ['gems' => 'consumable'], 'google' => ['coins' => 'consumable']]);
    }

    public function test_a_request_without_a_customer_is_rejected(): void
    {
        $expected = ['code' => 'unauthenticated', 'message' => 'Unauthenticated.'];

        $this->postJson('/iap/purchases', self::GOOGLE)->assertStatus(401)->assertExactJson($expected);
        $this->post('/iap/purchases', self::GOOGLE)->assertStatus(401)->assertExactJson($expected);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('malformedInput')]
    public function test_a_missing_or_malformed_field_is_rejected(array $input, string $field): void
    {
        $response = $this->actingAs(new User)->post('/iap/purchases', $input);

        $response->assertStatus(422)->assertJsonPath('code', 'invalid_request');
        $this->assertStringContainsString(str_replace('_', ' ', $field), (string) $response->json('message'));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function malformedInput(): iterable
    {
        yield 'no input' => [[], 'store'];
        yield 'unknown store' => [['store' => 'amazon'] + self::GOOGLE, 'store'];
        yield 'store is a list' => [['store' => ['google']] + self::GOOGLE, 'store'];
        yield 'google without product' => [['store' => 'google', 'purchase_token' => 'token'], 'product_id'];
        yield 'google with a product list' => [['product_id' => ['coins']] + self::GOOGLE, 'product_id'];
        yield 'google without token' => [['store' => 'google', 'product_id' => 'coins'], 'purchase_token'];
        yield 'google with an empty token' => [['purchase_token' => ''] + self::GOOGLE, 'purchase_token'];
        yield 'google with a token list' => [['purchase_token' => ['token']] + self::GOOGLE, 'purchase_token'];
        yield 'apple without transaction' => [['store' => 'apple'], 'signed_transaction'];
        yield 'apple with a malformed transaction' => [['store' => 'apple', 'signed_transaction' => 'a.b'], 'signed_transaction'];
    }

    public function test_a_product_that_is_not_declared_for_the_store_is_rejected(): void
    {
        foreach (['unknown', 'gems'] as $productId) {
            $this->actingAs(new User)
                ->postJson('/iap/purchases', ['product_id' => $productId] + self::GOOGLE)
                ->assertStatus(422)
                ->assertJsonPath('code', 'product_not_declared');
        }
    }
}
