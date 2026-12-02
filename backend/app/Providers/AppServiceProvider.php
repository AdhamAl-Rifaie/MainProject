<?php

namespace App\Providers;

use App\Models\Pharmacy;
use App\Models\User;
use App\Policies\PharmacyPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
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
        if ($this->app->isProduction()) {
            URL::useOrigin(config('app.url'));
            if (str_starts_with(config('app.url'), 'https://')) {
                URL::forceScheme('https');
            }
        }

        Gate::policy(Pharmacy::class, PharmacyPolicy::class);
        Gate::define('manage-pharmacies', [PharmacyPolicy::class, 'manage']);
        Gate::define('review-pharmacies', [PharmacyPolicy::class, 'review']);
        Gate::define('register-owned-pharmacy', [PharmacyPolicy::class, 'register']);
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

        RateLimiter::for('phone-login', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('password-recovery', fn (Request $request) => Limit::perMinute(10)
            ->by($request->path().'|'.$request->ip()));
        RateLimiter::for('email-verification', fn (Request $request) => Limit::perMinute(3)->by($request->user()->id));
        RateLimiter::for('phone-verification-send', fn (Request $request) => Limit::perMinute(3)->by($request->user()->id));
        RateLimiter::for('phone-verification-check', fn (Request $request) => Limit::perMinute(5)->by($request->user()->id));
        RateLimiter::for('team-invitations', fn (Request $request) => Limit::perMinute(10)->by($request->user()->id));
    }
}
