<?php

namespace Tests\Feature\Auth;

use Laravel\Sanctum\PersonalAccessToken;

class LoginTest extends AuthTestCase
{
    public function test_logs_in_existing_user_and_returns_management_token(): void
    {
        $user = $this->createUser();

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'correct-password',
            'device_name' => 'Postman',
        ])
            ->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.abilities.0', 'tokens:manage')
            ->assertJsonPath('data.user.email', $user->email)
            ->assertJsonStructure([
                'data' => ['access_token', 'expires_at'],
            ]);

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'Postman',
        ]);
    }

    public function test_rejects_invalid_credentials(): void
    {
        $user = $this->createUser();

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Invalid credentials.');

        $this->assertSame(0, PersonalAccessToken::query()->count());
    }

    public function test_throttles_login_attempts_by_email_and_ip(): void
    {
        config()->set('sfx.rate_limits.login_per_minute', 1);
        $user = $this->createUser();

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertUnauthorized();

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertTooManyRequests();
    }
}
