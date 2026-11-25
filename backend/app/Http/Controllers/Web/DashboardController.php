<?php

namespace App\Http\Controllers\Web;

use App\Domain\Identity\Queries\IdentityMetrics;
use App\Domain\Identity\Services\AuthService;
use App\Domain\Pharmacies\Queries\PharmacyDirectory;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function login(LoginRequest $request, AuthService $auth): RedirectResponse
    {
        $user = $auth->authenticateDashboard($request->validated());

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->put('dashboard_auth_version', $user->session_version);

        return redirect()->intended(route('dashboard'));
    }

    public function index(Request $request, IdentityMetrics $metrics, PharmacyDirectory $directory): View
    {
        $user = $request->user();
        $developer = $user->isDeveloper();

        return view('dashboard.index', [
            'developer' => $developer,
            'metrics' => $developer ? $metrics->totals($user) : [],
            'suspendedStaff' => $developer ? $directory->suspendedStaff($user) : null,
            'pharmacies' => $developer ? $directory->all($user) : $directory->assignedTo($user),
        ]);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }
}
