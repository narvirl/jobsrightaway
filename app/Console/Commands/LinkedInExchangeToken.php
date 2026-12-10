<?php

namespace App\Console\Commands;

use App\Services\LinkedInService;
use Illuminate\Console\Command;

class LinkedInExchangeToken extends Command
{
    protected $signature = 'linkedin:exchange-token {code}';

    protected $description = 'Exchange a LinkedIn authorization code for an access token and list managed pages';

    public function handle(LinkedInService $linkedin): int
    {
        $data = $linkedin->exchangeCode($this->argument('code'));

        $token = $data['access_token'] ?? null;
        $expires = $data['expires_in'] ?? '?';

        if (! $token) {
            $this->error('No access_token in response: '.json_encode($data));

            return self::FAILURE;
        }

        $this->info("Access token (expires in {$expires}s):");
        $this->line($token);

        $this->newLine();
        $this->info('Fetching your LinkedIn profile URN...');
        $personUrn = $linkedin->me($token);
        $this->line("Person URN: {$personUrn}");

        $this->newLine();
        $this->info('Add these to your .env on the server:');
        $this->line("LINKEDIN_ACCESS_TOKEN={$token}");
        $this->line("LINKEDIN_ORG_URN={$personUrn}");

        return self::SUCCESS;
    }
}
