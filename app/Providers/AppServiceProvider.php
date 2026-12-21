<?php

namespace App\Providers;

use App\Saw\SawCalculator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SawCalculator::class, fn () => SawCalculator::dariKonfigurasi());
    }

    public function boot(): void {}
}
