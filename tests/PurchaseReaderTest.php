<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Tests;

use Cable8mm\LaravelIap\Enums\PurchaseStatus;
use Cable8mm\LaravelIap\Models\Purchase;
use Cable8mm\LaravelIap\PurchaseReader;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;

final class PurchaseReaderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('migrate');
    }

    public function test_a_customer_without_purchases_gets_an_empty_list(): void
    {
        $this->purchase($this->customer(2));

        $this->assertSame([], app(PurchaseReader::class)->purchasesOf($this->customer(1))->toArray());
    }

    public function test_every_field_of_a_purchase_is_returned(): void
    {
        $purchase = $this->purchase($this->customer(1), [
            'store' => 'apple',
            'environment' => 'production',
            'product_id' => 'com.example.pro',
            'product_type' => 'subscription',
            'purchased_at' => CarbonImmutable::parse('2026-12-01T09:00:00+09:00'),
            'expires_at' => CarbonImmutable::parse('2027-01-01T00:00:00Z'),
            'auto_renews' => true,
        ]);

        $this->assertSame([[
            'id' => $purchase->id,
            'store' => 'apple',
            'environment' => 'production',
            'product_id' => 'com.example.pro',
            'product_type' => 'subscription',
            'status' => 'active',
            'quantity' => 1,
            'refunded_quantity' => 0,
            'finished' => false,
            'purchased_at' => '2026-12-01T00:00:00Z',
            'expires_at' => '2027-01-01T00:00:00Z',
            'auto_renews' => true,
            'entitled' => true,
            'refund_url' => null,
        ]], app(PurchaseReader::class)->purchasesOf($this->customer(1))->toArray());
    }

    public function test_only_the_purchases_of_the_customer_are_returned_newest_first(): void
    {
        $customer = $this->customer(1);
        $middle = $this->purchase($customer, ['purchased_at' => CarbonImmutable::parse('2026-12-02')]);
        $newest = $this->purchase($customer, ['purchased_at' => CarbonImmutable::parse('2026-12-03')]);
        $oldest = $this->purchase($customer, ['purchased_at' => CarbonImmutable::parse('2026-12-01')]);
        $this->purchase($this->customer(2));
        $this->purchase(null);

        $this->assertSame(
            [$newest->id, $middle->id, $oldest->id],
            app(PurchaseReader::class)->purchasesOf($customer)->modelKeys(),
        );
    }

    #[DataProvider('statuses')]
    public function test_only_active_and_grace_period_are_entitled(PurchaseStatus $status): void
    {
        $this->purchase($this->customer(1), ['status' => $status]);

        $this->assertSame(
            in_array($status->value, ['active', 'grace_period'], true),
            app(PurchaseReader::class)->purchasesOf($this->customer(1))->sole()->entitled,
        );
    }

    /**
     * @return iterable<string, array{PurchaseStatus}>
     */
    public static function statuses(): iterable
    {
        foreach (PurchaseStatus::cases() as $status) {
            yield $status->value => [$status];
        }
    }

    public function test_times_are_stored_in_utc_in_any_application_time_zone(): void
    {
        $original = date_default_timezone_get();
        date_default_timezone_set('Asia/Seoul');

        try {
            $this->purchase($this->customer(1), ['purchased_at' => CarbonImmutable::parse('2026-12-01 09:00:00')]);

            $this->assertSame('2026-12-01 00:00:00', DB::table('iap_purchases')->value('purchased_at'));
            $this->assertSame(
                '2026-12-01T00:00:00Z',
                app(PurchaseReader::class)->purchasesOf($this->customer(1))->sole()->purchased_at->toIso8601ZuluString(),
            );
        } finally {
            date_default_timezone_set($original);
        }
    }

    public function test_purchases_are_unchanged_after_the_application_restarts(): void
    {
        $database = (string) tempnam(sys_get_temp_dir(), 'iap');

        try {
            $this->useDatabase($database);
            Artisan::call('migrate');
            $this->purchase($this->customer(1));
            $before = app(PurchaseReader::class)->purchasesOf($this->customer(1))->toArray();

            $this->refreshApplication();
            $this->useDatabase($database);

            $this->assertCount(1, $before);
            $this->assertSame($before, app(PurchaseReader::class)->purchasesOf($this->customer(1))->toArray());
        } finally {
            DB::purge();
            File::delete($database);
        }
    }

    public function test_published_migrations_do_not_run_twice(): void
    {
        $name = '2026_12_26_000000_create_iap_purchases_table.php';
        $target = database_path("migrations/{$name}");

        try {
            Artisan::call('vendor:publish', ['--tag' => 'iap-migrations']);

            $this->assertFileEquals(__DIR__."/../database/migrations/{$name}", $target);
            $this->assertSame(0, Artisan::call('migrate:fresh'));
        } finally {
            File::delete($target);
        }
    }

    private function useDatabase(string $path): void
    {
        config()->set('database.connections.testing.database', $path);
        DB::purge();
    }

    private function customer(int $id): Model
    {
        return (new User)->forceFill(['id' => $id]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function purchase(?Model $customer, array $attributes = []): Purchase
    {
        $purchase = (new Purchase)->forceFill($attributes + [
            'store' => 'google',
            'environment' => 'sandbox',
            'product_id' => 'coins',
            'product_type' => 'consumable',
            'status' => 'active',
            'quantity' => 1,
            'purchased_at' => CarbonImmutable::parse('2026-12-01'),
        ]);
        $purchase->customer()->associate($customer);
        $purchase->save();

        return $purchase;
    }
}
