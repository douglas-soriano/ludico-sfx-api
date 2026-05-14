<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class AuthTestCase extends TestCase
{
    use RefreshDatabase;

    protected function createUser(string $password = 'correct-password'): User
    {
        return User::factory()->create([
            'email' => 'author@example.com',
            'password' => $password,
        ]);
    }
}
