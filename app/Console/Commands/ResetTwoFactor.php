<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('users:reset-two-factor {email : Email of the admin who lost their authenticator app}')]
#[Description('Remove an admin\'s authenticator app, so they set up a new one at their next sign-in')]
class ResetTwoFactor extends Command
{
    public function handle(): int
    {
        $user = User::firstWhere('email', $this->argument('email'));

        if (! $user) {
            $this->error('No user with that email.');

            return self::FAILURE;
        }

        $user->saveAppAuthenticationSecret(null);
        $user->saveAppAuthenticationRecoveryCodes(null);
        $this->info("{$user->email} sets up a new authenticator app at the next admin sign-in.");

        return self::SUCCESS;
    }
}
