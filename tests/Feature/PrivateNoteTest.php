<?php

namespace Tests\Feature;

use App\Models\PrivateNote;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\ApiAuth;
use Tests\TestCase;

class PrivateNoteTest extends TestCase
{
    use ApiAuth;

    public function test_private_note_body_is_encrypted_at_rest(): void
    {
        $user = $this->apiUser();
        $token = $this->vaultToken($user);

        $created = $this->withToken($token)->postJson('/api/private/notes', [
            'title' => 'Bank',
            'body' => 'super-secret-body',
        ])->assertCreated()->assertJsonPath('body', 'super-secret-body')->json();

        $raw = DB::connection('private')->table('private_notes')->where('id', $created['id'])->value('body');

        $this->assertNotSame('super-secret-body', $raw);
        $this->assertStringNotContainsString('super-secret-body', $raw);
        $this->assertSame('super-secret-body', PrivateNote::find($created['id'])->body);
    }

    public function test_private_note_crud_and_isolation(): void
    {
        $owner = $this->apiUser();
        $ownerToken = $this->vaultToken($owner);

        $created = $this->withToken($ownerToken)->postJson('/api/private/notes', [
            'title' => 'A',
            'body' => 'B',
        ])->assertCreated()->json();

        $this->withToken($ownerToken)->getJson('/api/private/notes')
            ->assertOk()
            ->assertJsonCount(1);

        $this->withToken($ownerToken)->getJson("/api/private/notes/{$created['id']}")
            ->assertOk()
            ->assertJsonPath('body', 'B');

        $this->withToken($ownerToken)->putJson("/api/private/notes/{$created['id']}", ['body' => 'C'])
            ->assertOk()
            ->assertJsonPath('body', 'C');

        $this->withToken($ownerToken)->deleteJson("/api/private/notes/{$created['id']}")->assertNoContent();

        $other = $this->apiUser();
        $otherToken = $this->vaultToken($other);
        $note = PrivateNote::create(['user_id' => $owner->id, 'title' => 'X', 'body' => 'Y']);

        $this->withToken($otherToken)->getJson("/api/private/notes/{$note->id}")->assertNotFound();
        $this->withToken($otherToken)->putJson("/api/private/notes/{$note->id}", ['body' => 'hack'])->assertNotFound();
        $this->withToken($otherToken)->deleteJson("/api/private/notes/{$note->id}")->assertNotFound();
    }

    public function test_private_notes_require_vault_token(): void
    {
        $user = $this->apiUser();

        $this->withToken($this->accessToken($user))
            ->postJson('/api/private/notes', ['title' => 'A', 'body' => 'B'])
            ->assertUnauthorized();
    }
}
