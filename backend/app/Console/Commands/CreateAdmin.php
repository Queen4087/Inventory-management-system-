<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\Console\Exception\RuntimeException as ConsoleException;
use Symfony\Component\Console\Question\Question;

class CreateAdmin extends Command
{
    // No options or arguments on purpose: a password passed that way would
    // end up in shell history and the process list.
    protected $signature = 'admin:create';

    protected $description = 'Create the first administrator account (interactive)';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Run this command in an interactive terminal.');

            return self::FAILURE;
        }

        if ($this->adminExists()) {
            $this->error('An administrator already exists. Nothing was changed.');

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Name'));
        $email = Str::lower(trim((string) $this->ask('Email')));

        try {
            $password = $this->askHidden('Password (at least 12 characters, not shown)');
            $confirmation = $this->askHidden('Confirm password');
        } catch (ConsoleException) {
            $this->error('This terminal cannot hide input. Nothing was changed.');

            return self::FAILURE;
        }

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirmation],
            [
                'name' => 'required|string|max:255',
                'email' => 'required|email|max:255|unique:users,email',
                'password' => ['required', 'string', 'confirmed', 'different:email', Password::defaults()],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $created = DB::transaction(function () use ($name, $email, $password) {
            foreach (Role::ALL as $role) {
                Role::firstOrCreate(['name' => $role]);
            }

            // Lock, then look again, so two runs at once cannot both succeed.
            $adminRole = Role::where('name', Role::ADMIN)->lockForUpdate()->firstOrFail();

            if ($this->adminExists()) {
                return false;
            }

            // The "hashed" cast on the User model hashes the password.
            User::create(['name' => $name, 'email' => $email, 'password' => $password, 'role_id' => $adminRole->id]);

            return true;
        });

        if (! $created) {
            $this->error('An administrator already exists. Nothing was changed.');

            return self::FAILURE;
        }

        $this->info('Administrator created.');

        return self::SUCCESS;
    }

    private function adminExists(): bool
    {
        return User::whereHas('role', fn ($query) => $query->where('name', Role::ADMIN))->exists();
    }

    /** Read without echo, and fail instead of falling back to visible input. */
    private function askHidden(string $prompt): string
    {
        $question = (new Question($prompt))->setHidden(true)->setHiddenFallback(false)->setTrimmable(false);

        // Keep spaces (the login form does not trim passwords), drop the newline.
        return rtrim((string) $this->output->askQuestion($question), "\r\n");
    }
}
