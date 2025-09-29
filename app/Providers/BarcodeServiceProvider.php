<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\BarcodeGenerator;
use Hypervel\Support\ServiceProvider;

class BarcodeServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->bind('BarcodeGenerator', function ($app) {
            return new BarcodeGenerator();
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void {}
}
