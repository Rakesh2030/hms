<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register Captcha Service Provider
        $this->app->register(\Mews\Captcha\CaptchaServiceProvider::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (
            $this->app->environment('production')
            && ! $this->app->runningInConsole()
            && ! in_array(request()->getHost(), ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true)
        ) {
            URL::forceScheme('https');
        }

        // Share settings with all Blade files so logo, title and footer are dynamic.
        View::composer('*', function ($view) {
            $appSettings = Cache::remember('app_settings', 3600, function () {
                return Schema::hasTable('settings') ? Setting::first() : null;
            });

            $view->with('appSettings', $appSettings);
        });
        Gate::define('viewApiDocs', function ($user = null) {
            return app()->environment('local')
                || ($user !== null && $user->hasRole('Admin'));
        });
    }
}
