<?php

namespace Tests\Concerns;

use App\Models\User;
use App\Models\Vault;
use App\Services\JwtService;
use Illuminate\Support\Facades\Hash;

trait ApiAuth
{
    protected function apiUser(array $attributes = []): User
    {
        return User::factory()->create($attributes);
    }

    protected function accessToken(User $user): string
    {
        return app(JwtService::class)->issue($user->id, 'access', 60);
    }

    protected function vaultToken(User $user, string $password = 'vault-pass-123'): string
    {
        Vault::create([
            'user_id' => $user->id,
            'password_hash' => Hash::make($password),
        ]);

        return app(JwtService::class)->issue($user->id, 'vault', 15);
    }
}
