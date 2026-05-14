<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Laravel\Sanctum\Sanctum;

class ApiTokenTest extends AuthTestCase
{
    public function test_requires_authenticated_user_for_me(): void
    {
        $this->getJson('/api/auth/me')
            ->assertUnauthorized();
    }

    public function test_returns_current_user(): void
    {
        $user = $this->createUser();
        Sanctum::actingAs($user, ['tokens:manage']);

        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonMissingPath('data.password');
    }

    public function test_creates_sfx_read_api_token(): void
    {
        $user = $this->createUser();
        Sanctum::actingAs($user, ['tokens:manage']);

        $this->postJson('/api/auth/tokens', [
            'name' => 'Production integration',
        ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Production integration')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.abilities.0', 'sfx:read')
            ->assertJsonStructure([
                'data' => ['id', 'access_token', 'created_at'],
            ]);

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'Production integration',
        ]);
    }

    public function test_sfx_read_token_cannot_create_more_tokens(): void
    {
        $user = $this->createUser();
        Sanctum::actingAs($user, ['sfx:read']);

        $this->postJson('/api/auth/tokens', [
            'name' => 'Attempted token',
        ])
            ->assertForbidden();
    }

    public function test_lists_tokens_without_exposing_plain_text_tokens(): void
    {
        $user = $this->createUser();
        $user->createToken('Existing integration', ['sfx:read']);
        Sanctum::actingAs($user, ['tokens:manage']);

        $response = $this->getJson('/api/auth/tokens')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Existing integration')
            ->assertJsonMissingPath('data.0.access_token');

        $this->assertArrayNotHasKey('access_token', $response->json('data.0'));
    }

    public function test_revokes_own_token(): void
    {
        $user = $this->createUser();
        $token = $user->createToken('Old integration', ['sfx:read'])->accessToken;
        Sanctum::actingAs($user, ['tokens:manage']);

        $this->deleteJson('/api/auth/tokens/'.$token->id)
            ->assertNoContent();

        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $token->id,
        ]);
    }

    public function test_cannot_revoke_another_users_token(): void
    {
        $user = $this->createUser();
        $otherUser = User::factory()->create([
            'email' => 'other@example.com',
        ]);
        $token = $otherUser->createToken('Other integration', ['sfx:read'])->accessToken;
        Sanctum::actingAs($user, ['tokens:manage']);

        $this->deleteJson('/api/auth/tokens/'.$token->id)
            ->assertNotFound();

        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => $token->id,
        ]);
    }

    public function test_throttles_token_management_requests(): void
    {
        config()->set('sfx.rate_limits.token_management_per_minute', 1);
        $user = $this->createUser();
        Sanctum::actingAs($user, ['tokens:manage']);

        $this->getJson('/api/auth/tokens')
            ->assertOk();

        $this->getJson('/api/auth/tokens')
            ->assertTooManyRequests();
    }
}
