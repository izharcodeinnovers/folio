<?php

namespace App\Console\Commands;

use App\Models\PlatformAdmin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreatePlatformAdmin extends Command
{
    protected $signature = 'commerce:admin {email} {--name=Platform Administrator}';

    protected $description = 'Create an Admin using a securely prompted password';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Run interactively to enter the password securely.');

            return self::FAILURE;
        }
        $password = $this->secret('Password (at least 12 characters)');
        $data = ['email' => strtolower($this->argument('email')), 'name' => $this->option('name'), 'password' => $password];
        $validator = Validator::make($data, ['email' => 'required|email|unique:platform_admins,email', 'name' => 'required|string|max:200', 'password' => 'required|string|min:12']);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }
        PlatformAdmin::create($data + ['role' => 'admin', 'active' => true]);
        $this->info('Admin created. Sign in at /admin/login.');

        return self::SUCCESS;
    }
}
