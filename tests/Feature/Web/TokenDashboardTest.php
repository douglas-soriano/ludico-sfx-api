<?php

namespace Tests\Feature\Web;

use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

class TokenDashboardTest extends WebTestCase
{
    public function test_dashboard_requires_authentication(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_authenticated_user_accesses_dashboard(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertViewIs('dashboard');
    }

    public function test_dashboard_lists_user_tokens(): void
    {
        $user = $this->createUser();
        $user->createToken('Integração produção', ['sfx:read']);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk()
            ->assertSee('Integração produção');
    }

    public function test_creates_token_with_sfx_read_ability(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->post('/tokens', ['name' => 'Meu Token'])
            ->assertRedirect(route('dashboard'));

        $token = PersonalAccessToken::query()
            ->where('tokenable_id', $user->id)
            ->where('name', 'Meu Token')
            ->first();

        $this->assertNotNull($token);
        $this->assertTrue($token->can('sfx:read'));
    }

    public function test_plain_token_appears_once_in_session_after_creation(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)
            ->post('/tokens', ['name' => 'Token Flash']);

        $response->assertRedirect(route('dashboard'));

        $this->followRedirects($response)
            ->assertSee('Token criado');
    }

    public function test_create_token_requires_name(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->post('/tokens', ['name' => ''])
            ->assertSessionHasErrors('name');
    }

    public function test_create_token_validates_expires_at_must_be_future(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->post('/tokens', [
                'name' => 'Token',
                'expires_at' => now()->subDay()->format('Y-m-d\TH:i'),
            ])
            ->assertSessionHasErrors('expires_at');
    }

    public function test_revokes_own_token(): void
    {
        $user = $this->createUser();
        $newToken = $user->createToken('Para revogar', ['sfx:read']);
        $tokenId = $newToken->accessToken->id;

        $this->actingAs($user)
            ->delete("/tokens/{$tokenId}")
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $tokenId]);
    }

    public function test_cannot_revoke_another_users_token(): void
    {
        $owner = $this->createUser();
        $attacker = User::factory()->create();

        $newToken = $owner->createToken('Token do dono', ['sfx:read']);
        $tokenId = $newToken->accessToken->id;

        $this->actingAs($attacker)
            ->delete("/tokens/{$tokenId}")
            ->assertNotFound();

        $this->assertDatabaseHas('personal_access_tokens', ['id' => $tokenId]);
    }

    public function test_dashboard_does_not_expose_plain_token_values(): void
    {
        $user = $this->createUser();
        $user->createToken('Segredo', ['sfx:read']);

        $response = $this->actingAs($user)->get('/dashboard');

        foreach (PersonalAccessToken::query()->where('tokenable_id', $user->id)->pluck('token') as $hash) {
            $response->assertDontSee($hash);
        }
    }
}
