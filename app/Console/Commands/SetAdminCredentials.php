<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class SetAdminCredentials extends Command
{
    protected $signature = 'admin:credentials {email=ashvillhealthclinic@gmail.com : The new staff login email}';

    protected $description = 'Set the staff login email and password (the password is typed hidden, never stored in a file)';

    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email')));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('That is not a valid email address.');
            return self::FAILURE;
        }

        $password = $this->secret('New password (typing is hidden)');
        $confirm = $this->secret('Type the password again');

        if (strlen((string) $password) < 10) {
            $this->error('Use at least 10 characters.');
            return self::FAILURE;
        }

        if ($password !== $confirm) {
            $this->error('The two passwords do not match. Nothing was changed.');
            return self::FAILURE;
        }

        // Reuse the existing staff account (so nothing else breaks); create one only if none exists.
        $admin = User::where('is_admin', true)->orderBy('id')->first()
            ?? User::where('email', $email)->first()
            ?? new User();

        $admin->forceFill([
            'name' => $admin->name ?: 'Clinic Admin',
            'email' => $email,
            'password' => Hash::make($password),
            'is_admin' => true,
        ])->save();

        $this->info("Done. Staff login is now {$email}");

        return self::SUCCESS;
    }
}
