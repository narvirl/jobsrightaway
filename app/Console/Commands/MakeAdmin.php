<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;

#[Signature('users:make-admin {email : Email of an existing account}')]
#[Description('Give an existing user access to the /admin panel')]
class MakeAdmin extends Command
{
    public function handle(): int
    {
        $user = User::firstWhere('email', $this->argument('email'));

        if (! $user) {
            $this->error('No user with that email. Register on the site (or run make:filament-user) first.');

            return self::FAILURE;
        }

        $user->assignRole(Role::findOrCreate('admin', 'web'));
        $this->info("{$user->email} can now sign in at /admin.");

        return self::SUCCESS;
    }
}
