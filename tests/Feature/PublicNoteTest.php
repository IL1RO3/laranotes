<?php

namespace Tests\Feature;

use Tests\Concerns\ApiAuth;
use Tests\TestCase;

class PublicNoteTest extends TestCase
{
    use ApiAuth;

    public function test_notes_require_authentication(): void
    {
        $this->getJson('/api/notes')->assertUnauthorized();
    }

    public function test_user_can_create_list_show_update_and_delete_notes(): void
    {
        $user = $this->apiUser();
        $token = $this->accessToken($user);

        $created = $this->withToken($token)->postJson('/api/notes', [
            'title' => 'Groceries',
            'body' => 'Milk',
        ])->assertCreated()->assertJsonPath('title', 'Groceries')->json();

        $this->withToken($token)->getJson('/api/notes')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $created['id']);

        $this->withToken($token)->getJson("/api/notes/{$created['id']}")
            ->assertOk()
            ->assertJsonPath('body', 'Milk');

        $this->withToken($token)->putJson("/api/notes/{$created['id']}", ['title' => 'Updated'])
            ->assertOk()
            ->assertJsonPath('title', 'Updated');

        $this->withToken($token)->deleteJson("/api/notes/{$created['id']}")->assertNoContent();

        $this->assertDatabaseMissing('notes', ['id' => $created['id']]);
    }

    public function test_user_cannot_touch_another_users_note(): void
    {
        $owner = $this->apiUser();
        $other = $this->apiUser();
        $note = $owner->notes()->create(['title' => 'Mine', 'body' => 'x']);

        $otherToken = $this->accessToken($other);

        $this->withToken($otherToken)->getJson("/api/notes/{$note->id}")->assertNotFound();
        $this->withToken($otherToken)->putJson("/api/notes/{$note->id}", ['title' => 'hack'])->assertNotFound();
        $this->withToken($otherToken)->deleteJson("/api/notes/{$note->id}")->assertNotFound();

        $this->assertDatabaseHas('notes', ['id' => $note->id, 'title' => 'Mine']);
    }
}
