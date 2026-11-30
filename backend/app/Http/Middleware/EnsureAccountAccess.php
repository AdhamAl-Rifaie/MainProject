<?php

namespace App\Http\Middleware;

use App\Domain\Identity\Actions\RecordCustomerActivity;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountAccess
{
    public function __construct(private RecordCustomerActivity $activity) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($request->hasSession() && Auth::guard('web')->check() && ($user->suspended_at !== null
            || $request->session()->get('dashboard_auth_version') !== $user->session_version)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                abort(401, 'Your browser session has ended.');
            }

            return redirect()->route('login');
        }

        abort_if($user->suspended_at !== null, 403);

        $this->activity->record($user);

        return $next($request);
    }
}
