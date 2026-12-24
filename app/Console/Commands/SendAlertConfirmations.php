<?php

namespace App\Console\Commands;

use App\Services\AlertConfirmations;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('alerts:confirm {--limit=8 : Stop after this many emails}')]
#[Description('Send the "confirm your email" messages that did not fit in the daily limit earlier')]
class SendAlertConfirmations extends Command
{
    public function handle(AlertConfirmations $confirmations): int
    {
        $this->info("Sent {$confirmations->sendWaiting((int) $this->option('limit'))} confirmations.");

        return self::SUCCESS;
    }
}
