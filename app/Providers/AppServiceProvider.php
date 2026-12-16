<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Paginator::defaultView('pagination.tailwind');

        Blade::directive('brl', function ($expression) {
            return "<?php \$__brl = {$expression}; echo (\$__brl === null || \$__brl === '') ? '—' : 'R$ '.number_format((float) \$__brl, 2, ',', '.'); ?>";
        });
    }
}
