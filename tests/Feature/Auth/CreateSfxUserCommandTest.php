<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateSfxUserCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_user_manually(): void
    {
        $this->artisan('sfx:user-create', [
            'email' => 'author@example.com',
            '--name' => 'Author',
            '--password' => 'secure-password',
        ])
            ->expectsOutputToContain('User created.')
            ->assertSuccessful();

        $user = User::query()->where('email', 'author@example.com')->firstOrFail();

        $this->assertSame('Author', $user->name);
        $this->assertTrue(Hash::check('secure-password', $user->password));
    }

    public function test_requires_force_to_update_existing_user(): void
    {
        User::factory()->create([
            'email' => 'author@example.com',
            'name' => 'Old Author',
        ]);

        $this->artisan('sfx:user-create', [
            'email' => 'author@example.com',
            '--name' => 'New Author',
            '--password' => 'new-password',
        ])
            ->expectsOutputToContain('User already exists.')
            ->assertFailed();

        $this->assertDatabaseHas('users', [
            'email' => 'author@example.com',
            'name' => 'Old Author',
        ]);
    }

    public function test_force_updates_existing_user(): void
    {
        User::factory()->create([
            'email' => 'author@example.com',
            'name' => 'Old Author',
        ]);

        $this->artisan('sfx:user-create', [
            'email' => 'author@example.com',
            '--name' => 'New Author',
            '--password' => 'new-password',
            '--force' => true,
        ])
            ->expectsOutputToContain('User updated.')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'email' => 'author@example.com',
            'name' => 'New Author',
        ]);
    }
}
