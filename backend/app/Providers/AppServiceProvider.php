<?php

namespace App\Providers;

use App\Models\Pharmacy;
use App\Models\User;
use App\Policies\PharmacyPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Pharmacy::class, PharmacyPolicy::class);
        Gate::define('manage-pharmacies', [PharmacyPolicy::class, 'manage']);
        Gate::define('onboard-pharmacies', [PharmacyPolicy::class, 'onboard']);
        Gate::define('write-catalog', fn (User $user) => $user->role === User::ROLE_ADMIN && $user->suspended_at === null);
        Gate::define('access-products', fn (User $user) => ! $user->isDeveloper() && $user->suspended_at === null);

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)
            ->by($request->user() ? 'user:'.$request->user()->id : 'ip:'.$request->ip()));

        RateLimiter::for('authentication', function (Request $request) {
            $email = $request->input('email');
            $identity = is_string($email) ? strtolower(trim($email)) : '';

            return [
                Limit::perMinute(20)->by('ip:'.$request->ip()),
                Limit::perMinute(5)->by('identity:'.hash('sha256', $identity.'|'.$request->ip())),
            ];
        });
    }
}
