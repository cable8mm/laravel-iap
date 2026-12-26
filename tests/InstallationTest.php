<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Tests;

use Cable8mm\LaravelIap\IapServiceProvider;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

final class InstallationTest extends TestCase
{
    public function test_the_package_is_discovered_and_starts_without_store_credentials(): void
    {
        $this->assertNotEmpty(app()->getProviders(IapServiceProvider::class));

        foreach (['bundle_id', 'issuer_id', 'key_id', 'private_key'] as $key) {
            $this->assertNull(config("iap.apple.{$key}"));
        }

        foreach (['package_name', 'credentials', 'pubsub_audience', 'pubsub_service_account'] as $key) {
            $this->assertNull(config("iap.google.{$key}"));
        }
    }

    public function test_the_default_configuration_is_available_without_publishing(): void
    {
        $this->assertSame(['apple' => [], 'google' => []], config('iap.products'));
        $this->assertSame('iap', config('iap.routes.prefix'));
        $this->assertSame(['api', 'auth'], config('iap.routes.purchase_middleware'));
        $this->assertSame(['api'], config('iap.routes.notification_middleware'));
        $this->assertNull(config('iap.queue.connection'));
        $this->assertNull(config('iap.queue.name'));
    }

    public function test_the_configuration_can_be_published(): void
    {
        $target = config_path('iap.php');
        File::delete($target);

        try {
            $this->assertSame(0, Artisan::call('vendor:publish', ['--tag' => 'iap-config']));

            $this->assertFileEquals(__DIR__.'/../config/iap.php', $target);
        } finally {
            File::delete($target);
        }
    }
}
