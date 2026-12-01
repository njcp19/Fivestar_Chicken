<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'pos:create-admin {email? : Admin email} {--name= : Display name}';

    protected $description = 'Create an administrator, or promote an existing user and reset their password (e.g. a forgotten admin password).';

    public function handle(): int
    {
        $email = $this->argument('email') ?: $this->ask('Email');
        $existing = User::where('email', $email)->first();

        $name = $this->option('name') ?: ($existing?->name ?: $this->ask('Name', 'Administrator'));
        $password = $this->secret('Password (min 8 characters)');
        $confirm = $this->secret('Confirm password');

        $validator = Validator::make(
            ['email' => $email, 'password' => $password],
            ['email' => 'required|email', 'password' => 'required|min:8']
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        if ($password !== $confirm) {
            $this->error('Passwords do not match.');

            return self::FAILURE;
        }

        User::updateOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => $password, 'role' => 'admin']
        );

        $this->info($existing ? "Updated {$email}: now an administrator with the new password." : "Administrator {$email} created.");

        return self::SUCCESS;
    }
}
