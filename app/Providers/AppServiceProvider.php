<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\CarrierService;
use App\Observers\CarrierServiceObserver;
use Hypervel\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        CarrierService::observe(CarrierServiceObserver::class);
    }

    public function register(): void {}
}
