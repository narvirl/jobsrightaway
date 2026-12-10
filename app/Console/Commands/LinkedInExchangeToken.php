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
        $this->info('Fetching your LinkedIn Pages...');
        $orgs = $linkedin->organizations($token);

        if (empty($orgs)) {
            $this->warn('No organization admin roles found. Make sure the LinkedIn Page is linked to this app.');

            return self::SUCCESS;
        }

        $this->table(['URN', 'Role'], array_map(fn ($o) => [
            $o['organization'] ?? '—',
            $o['role'] ?? '—',
        ], $orgs));

        $this->newLine();
        $this->info('Add these to your .env on the server:');
        $this->line("LINKEDIN_ACCESS_TOKEN={$token}");
        $this->line('LINKEDIN_ORG_URN='.($orgs[0]['organization'] ?? 'urn:li:organization:XXXXX'));

        return self::SUCCESS;
    }
}
