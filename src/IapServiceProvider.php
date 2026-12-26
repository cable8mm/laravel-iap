<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap;

use Illuminate\Support\ServiceProvider;

final class IapServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/iap.php', 'iap');
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/iap.php');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/iap.php' => $this->app->configPath('iap.php'),
            ], 'iap-config');
        }
    }
}
