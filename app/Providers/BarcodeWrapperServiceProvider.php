<?php

declare(strict_types=1);

namespace App\Providers;

use Hypervel\Support\ServiceProvider;
use Milon\Barcode\BarcodeServiceProvider as MilonBarcodeProvider;

class BarcodeWrapperServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->register(MilonBarcodeProvider::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
