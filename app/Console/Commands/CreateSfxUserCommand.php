<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class CreateSfxUserCommand extends Command
{
    protected $signature = 'sfx:user-create
        {email : User email address}
        {--name= : User display name}
        {--password= : User password. If omitted, the command prompts for it}
        {--force : Update name/password when the user already exists}';

    protected $description = 'Create a Lúdico SFX API user manually.';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        $name = trim((string) ($this->option('name') ?: $email));
        $password = (string) ($this->option('password') ?: $this->secret('Password'));
        $force = (bool) $this->option('force');

        if ($password === '') {
            throw ValidationException::withMessages([
                'password' => 'Password is required.',
            ]);
        }

        $user = User::query()->where('email', $email)->first();

        if ($user && ! $force) {
            $this->components->error('User already exists. Re-run with --force to update name/password.');

            return self::FAILURE;
        }

        $user = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ],
        );

        $this->components->info($user->wasRecentlyCreated ? 'User created.' : 'User updated.');
        $this->components->twoColumnDetail('ID', (string) $user->id);
        $this->components->twoColumnDetail('Email', $user->email);

        return self::SUCCESS;
    }
}
