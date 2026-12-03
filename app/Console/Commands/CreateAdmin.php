<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Http\Controllers\Accounts\PasswordController;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

#[Signature('admin:create')]
#[Description('Create an admin account. No web page can do this.')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $account = Validator::make([
            'name' => $this->ask('Name'),
            'email' => Str::lower((string) $this->ask('Email address')),
            'password' => $this->secret('Password, with at least 8 characters'),
        ], [
            'name' => 'required|string|max:300',
            'email' => 'required|email:filter|max:200|unique:users',
            'password' => PasswordController::PASSWORD,
        ]);

        if ($account->fails()) {
            $this->error(implode(PHP_EOL, $account->errors()->all()));

            return self::FAILURE;
        }

        User::create([...$account->validated(), 'role' => Role::Admin, 'email_verified_at' => now()]);
        $this->info('The account exists and can log in.');

        return self::SUCCESS;
    }
}
