<?php

namespace App\Domain\Identity\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    /**
     * @param  array{name: string, email: string, password: string}  $credentials
     * @return array{user: User, token: string}
     */
    public function register(array $credentials): array
    {
        return DB::transaction(function () use ($credentials) {
            $user = new User([
                'name' => $credentials['name'],
                'email' => $credentials['email'],
                'password' => Hash::make($credentials['password']),
                'role' => User::ROLE_CUSTOMER,
            ]);

            return $this->issueToken($user);
        });
    }

    /**
     * @param  array{email: string, password: string}  $credentials
     * @return array{user: User, token: string}
     */
    public function login(array $credentials): array
    {
        return DB::transaction(fn () => $this->issueToken($this->authenticate($credentials, lock: true)));
    }

    public function loginByPhone(array $credentials): array
    {
        return DB::transaction(fn () => $this->issueToken($this->authenticate($credentials, lock: true, byPhone: true)));
    }

    /** @param array{email: string, password: string} $credentials */
    public function authenticateDashboard(array $credentials): User
    {
        $user = $this->authenticate($credentials);

        if (! $user->isDeveloper() && $user->role !== User::ROLE_ADMIN && ! $user->pharmacies()->exists()) {
            throw $this->invalidCredentials();
        }

        return $user;
    }

    /** @param array{email: string, password: string} $credentials */
    public function authenticateBrowser(array $credentials): User
    {
        return $this->authenticate($credentials);
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()->delete();
    }

    public function tokens(User $user): Collection
    {
        return $user->tokens()->latest('id')->get(['id', 'name', 'created_at', 'last_used_at']);
    }

    public function revokeToken(User $user, int $tokenId): void
    {
        $user->tokens()->findOrFail($tokenId)->delete();
    }

    public function revokeAllTokens(User $user): void
    {
        $user->tokens()->delete();
    }

    /** @param array{email: string, password: string} $credentials */
    private function authenticate(array $credentials, bool $lock = false, bool $byPhone = false): User
    {
        $user = User::where($byPhone ? 'verified_phone' : 'email', $credentials[$byPhone ? 'phone' : 'email'])
            ->when($lock, fn ($query) => $query->lockForUpdate())->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password) || $user->suspended_at !== null) {
            throw $this->invalidCredentials();
        }

        return $user;
    }

    /** @return array{user: User, token: string} */
    private function issueToken(User $user): array
    {
        $user->forceFill(['last_active_at' => now()])->save();

        return [
            'user' => $user,
            'token' => $user->createToken('auth_token')->plainTextToken,
        ];
    }

    private function invalidCredentials(): ValidationException
    {
        return ValidationException::withMessages(['email' => ['Invalid email or password']]);
    }
}
