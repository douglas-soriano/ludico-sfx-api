<?php

namespace Tests\Feature\Web;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class WebTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    protected function createUser(string $password = 'correct-password'): User
    {
        return User::factory()->create([
            'email' => 'user@example.com',
            'password' => $password,
        ]);
    }
}
