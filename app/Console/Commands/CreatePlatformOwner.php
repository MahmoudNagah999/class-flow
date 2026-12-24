<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Signature('platform:create-owner')]
#[Description('Create a platform owner account')]
class CreatePlatformOwner extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $name = (string) $this->ask('Name');
        $email = (string) $this->ask('Email address');
        $password = (string) $this->secret('Password (minimum 8 characters)');

        $validator = Validator::make(
            [
                'name' => $name,
                'email' => $email,
                'password' => $password,
            ],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8'],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $user = new User;

        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'is_platform_admin' => true,
        ]);

        $user->save();

        $this->components->info("Platform owner [{$user->email}] created.");

        return self::SUCCESS;
    }
}
