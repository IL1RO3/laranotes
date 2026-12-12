<?php

namespace Tests\Feature;

use App\Models\Vault;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\ApiAuth;
use Tests\TestCase;

class VaultTest extends TestCase
{
    use ApiAuth;

    public function test_setup_creates_hashed_vault_and_returns_vault_token(): void
    {
        $user = $this->apiUser();

        $response = $this->withToken($this->accessToken($user))->postJson('/api/private/setup', [
            'password' => 'vault-pass-123',
            'password_confirmation' => 'vault-pass-123',
        ])->assertOk()->assertJsonStructure(['vault_token', 'token_type', 'expires_in']);

        $this->assertNotEmpty($response->json('vault_token'));

        $vault = Vault::where('user_id', $user->id)->firstOrFail();

        $this->assertNotSame('vault-pass-123', $vault->password_hash);
        $this->assertStringStartsWith('$argon2id$', $vault->password_hash);
        $this->assertTrue(Hash::check('vault-pass-123', $vault->password_hash));
    }

    public function test_setup_twice_conflicts(): void
    {
        $user = $this->apiUser();
        $token = $this->accessToken($user);

        $this->withToken($token)->postJson('/api/private/setup', [
            'password' => 'vault-pass-123',
            'password_confirmation' => 'vault-pass-123',
        ])->assertOk();

        $this->withToken($token)->postJson('/api/private/setup', [
            'password' => 'another-pass-123',
            'password_confirmation' => 'another-pass-123',
        ])->assertStatus(409);
    }

    public function test_unlock_rejects_wrong_password(): void
    {
        $user = $this->apiUser();
        $this->vaultToken($user, 'vault-pass-123');

        $this->withToken($this->accessToken($user))
            ->postJson('/api/private/unlock', ['password' => 'wrong-password'])
            ->assertUnauthorized();
    }

    public function test_unlock_with_correct_password_returns_vault_token(): void
    {
        $user = $this->apiUser();
        $this->vaultToken($user, 'vault-pass-123');

        $this->withToken($this->accessToken($user))
            ->postJson('/api/private/unlock', ['password' => 'vault-pass-123'])
            ->assertOk()
            ->assertJsonStructure(['vault_token', 'token_type', 'expires_in']);
    }

    public function test_private_endpoints_reject_access_tokens(): void
    {
        $user = $this->apiUser();
        $token = $this->accessToken($user);

        $this->withToken($token)->getJson('/api/private/notes')->assertUnauthorized();
        $this->withToken($token)->getJson('/api/private/credentials')->assertUnauthorized();
    }
}
