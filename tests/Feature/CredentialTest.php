<?php

namespace Tests\Feature;

use App\Models\Credential;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\ApiAuth;
use Tests\TestCase;

class CredentialTest extends TestCase
{
    use ApiAuth;

    public function test_credential_secrets_are_encrypted_at_rest(): void
    {
        $user = $this->apiUser();
        $token = $this->vaultToken($user);

        $created = $this->withToken($token)->postJson('/api/private/credentials', [
            'name' => 'GitHub',
            'username' => 'ali',
            'password' => 'p@ssw0rd!',
            'url' => 'https://github.com',
            'notes' => '2fa backup codes',
        ])->assertCreated()->assertJsonPath('password', 'p@ssw0rd!')->json();

        $row = DB::connection('private')->table('credentials')->where('id', $created['id'])->first();

        $this->assertNotSame('p@ssw0rd!', $row->password);
        $this->assertStringNotContainsString('p@ssw0rd!', $row->password);
        $this->assertStringNotContainsString('2fa backup codes', (string) $row->notes);
        $this->assertSame('p@ssw0rd!', Credential::find($created['id'])->password);
    }

    public function test_credential_crud_and_isolation(): void
    {
        $owner = $this->apiUser();
        $ownerToken = $this->vaultToken($owner);

        $created = $this->withToken($ownerToken)->postJson('/api/private/credentials', [
            'name' => 'Mail',
            'username' => 'me@example.com',
            'password' => 'mail-pass',
        ])->assertCreated()->json();

        $this->withToken($ownerToken)->getJson('/api/private/credentials')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.password', 'mail-pass');

        $this->withToken($ownerToken)->getJson("/api/private/credentials/{$created['id']}")
            ->assertOk()
            ->assertJsonPath('username', 'me@example.com');

        $this->withToken($ownerToken)->putJson("/api/private/credentials/{$created['id']}", ['password' => 'new-pass'])
            ->assertOk()
            ->assertJsonPath('password', 'new-pass');

        $this->withToken($ownerToken)->deleteJson("/api/private/credentials/{$created['id']}")->assertNoContent();

        $other = $this->apiUser();
        $otherToken = $this->vaultToken($other);
        $credential = Credential::create([
            'user_id' => $owner->id,
            'name' => 'X',
            'password' => 'Y',
        ]);

        $this->withToken($otherToken)->getJson("/api/private/credentials/{$credential->id}")->assertNotFound();
    }
}
