<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class UpdateUserPassword extends Command
{
    private const EMAIL = 'izahar@codeinnovers.com';

    protected $signature = 'user:update-password';

    protected $description = 'Update the password for '.self::EMAIL;

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Run this command interactively to enter the new password.');

            return self::FAILURE;
        }

        $user = User::where('email', self::EMAIL)->first();

        if (! $user) {
            $this->error('User not found: '.self::EMAIL);

            return self::FAILURE;
        }

        $password = $this->secret('New password (at least 8 characters)', false);

        if (! is_string($password) || mb_strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
            $this->error('Enter a password of at least 8 characters and at most 72 bytes, with no null bytes.');

            return self::FAILURE;
        }

        if ($password !== $this->secret('Confirm new password', false)) {
            $this->error('The passwords do not match.');

            return self::FAILURE;
        }

        $user->update(['password' => $password]);

        $this->info('Password updated for '.self::EMAIL);

        return self::SUCCESS;
    }
}
