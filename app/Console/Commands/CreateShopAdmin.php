<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

#[Signature('shop:make-admin {--name= : Administrator name} {--email= : Administrator email} {--password= : Administrator password} {--reset-password : Reset existing administrator password if account already exists}')]
#[Description('Create or recover a SheStyle shop administrator account.')]
class CreateShopAdmin extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $existingAdmin = User::query()
            ->where('role', 'admin')
            ->first();

        if ($existingAdmin && ! $this->option('reset-password')) {
            $status = $existingAdmin->is_active ? 'active' : 'inactive';

            $this->error("An {$status} administrator account ({$existingAdmin->email}) already exists. No new account was created.");
            $this->line('Use the existing administrator account or run with --reset-password to update its password.');

            return self::FAILURE;
        }

        if ($existingAdmin && $this->option('reset-password')) {
            $password = (string) ($this->option('password') ?: $this->secret('New password (minimum 12 characters)'));
            $confirmation = $this->option('password') ? $password : (string) $this->secret('Confirm new password');

            if (strlen($password) < 12 || ! preg_match('/[a-z]/', $password) || ! preg_match('/[A-Z]/', $password) || ! preg_match('/\d/', $password) || $password !== $confirmation) {
                $this->error('Use a password with 12 or more characters, upper and lower case letters, and a number; both entries must match.');

                return self::FAILURE;
            }

            $existingAdmin->update([
                'password' => Hash::make($password),
                'is_active' => true,
                'email_verified_at' => $existingAdmin->email_verified_at ?? now(),
            ]);

            $this->info("Administrator password updated for {$existingAdmin->email}. Account is active. Sign in at /admin.");

            return self::SUCCESS;
        }

        $name = (string) ($this->option('name') ?: $this->ask('Administrator name'));
        $email = mb_strtolower(trim((string) ($this->option('email') ?: $this->ask('Administrator email'))));

        if (blank($name) || mb_strlen(trim($name)) > 255) {
            $this->error('Enter an administrator name between 1 and 255 characters.');

            return self::FAILURE;
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Enter a valid email address.');

            return self::FAILURE;
        }

        if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            $this->error('An account with that email already exists.');

            return self::FAILURE;
        }

        $password = (string) ($this->option('password') ?: $this->secret('Password (minimum 12 characters)'));
        $confirmation = $this->option('password') ? $password : (string) $this->secret('Confirm password');

        if (strlen($password) < 12 || ! preg_match('/[a-z]/', $password) || ! preg_match('/[A-Z]/', $password) || ! preg_match('/\d/', $password) || $password !== $confirmation) {
            $this->error('Use a password with 12 or more characters, upper and lower case letters, and a number; both entries must match.');

            return self::FAILURE;
        }

        User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'admin',
            'permissions' => null,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->info("Administrator {$email} created. Sign in at /admin.");

        return self::SUCCESS;
    }
}
