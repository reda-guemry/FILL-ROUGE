<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin {email : Email for the new administrator}';

    protected $description = 'Create a new administrator using an interactively entered password';

    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email')));
        $validator = Validator::make(['email' => $email], [
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        ]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $password = $this->secret('Password (at least 12 characters)');
        if (!is_string($password) || mb_strlen($password) < 12 || strlen($password) > 72) {
            $this->error('The password must contain at least 12 characters and at most 72 bytes.');

            return self::FAILURE;
        }

        if ($password !== $this->secret('Confirm password')) {
            $this->error('Passwords did not match.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($email, $password) {
            $user = User::create([
                'email' => $email,
                'first_name' => 'System',
                'last_name' => 'Administrator',
                'password' => $password,
                'status' => 'active',
            ]);
            $user->assignRole('admin');
        });

        $this->info('Administrator created.');

        return self::SUCCESS;
    }
}
