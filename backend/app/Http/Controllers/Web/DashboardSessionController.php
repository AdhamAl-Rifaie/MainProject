<?php

namespace App\Http\Controllers\Web;

use App\Domain\Identity\Services\AuthService;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\AccountResource;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class DashboardSessionController extends Controller
{
    public function store(LoginRequest $request, AuthService $auth): AccountResource
    {
        $user = $auth->authenticateBrowser($request->validated());
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->put('dashboard_auth_version', $user->session_version);

        return AccountResource::make($user);
    }

    public function destroy(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
