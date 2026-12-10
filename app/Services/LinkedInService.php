<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class LinkedInService
{
    private const API = 'https://api.linkedin.com/rest';

    private const VERSION = '202306';

    public function authUrl(): string
    {
        return 'https://www.linkedin.com/oauth/v2/authorization?'.http_build_query([
            'response_type' => 'code',
            'client_id' => config('linkedin.client_id'),
            'redirect_uri' => url(config('linkedin.redirect_uri')),
            'scope' => 'w_organization_social r_organization_social',
            'state' => 'jobsrightaway',
        ]);
    }

    public function exchangeCode(string $code): array
    {
        $res = Http::asForm()->post('https://www.linkedin.com/oauth/v2/accessToken', [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => url(config('linkedin.redirect_uri')),
            'client_id' => config('linkedin.client_id'),
            'client_secret' => config('linkedin.client_secret'),
        ]);

        $this->assertOk($res, 'Token exchange');

        return $res->json();
    }

    /** Returns the authenticated member's person URN, e.g. urn:li:person:ABC123 */
    public function me(string $token): string
    {
        // Try legacy /v2/me first (needs r_liteprofile), fall back to OIDC userinfo sub
        $legacy = Http::withToken($token)->get('https://api.linkedin.com/v2/me?projection=(id)');
        if ($legacy->successful() && $legacy->json('id')) {
            return 'urn:li:person:'.$legacy->json('id');
        }

        $res = Http::withToken($token)->get('https://api.linkedin.com/v2/userinfo');
        $this->assertOk($res, 'Profile lookup');

        $sub = $res->json('sub');
        if (! $sub) {
            throw new RuntimeException('Could not read sub from: '.$res->body());
        }

        return "urn:li:person:{$sub}";
    }

    /** Returns list of organizations the token can post to. */
    public function organizations(string $token): array
    {
        $res = Http::withToken($token)
            ->withHeaders(['LinkedIn-Version' => self::VERSION])
            ->get(self::API.'/organizationAcls', [
                'q' => 'roleAssignee',
                'role' => 'ADMINISTRATOR',
                'state' => 'APPROVED',
            ]);

        $this->assertOk($res, 'Org list');

        return $res->json('elements', []);
    }

    public function post(string $content): array
    {
        $token = config('linkedin.access_token');
        $author = config('linkedin.org_urn');

        if (! $token || ! $author) {
            throw new RuntimeException('LINKEDIN_ACCESS_TOKEN or LINKEDIN_ORG_URN not set.');
        }

        $res = Http::withToken($token)
            ->withHeaders([
                'X-Restli-Protocol-Version' => '2.0.0',
                'Content-Type' => 'application/json',
            ])
            ->asJson()
            ->post('https://api.linkedin.com/v2/ugcPosts', [
                'author' => $author,
                'lifecycleState' => 'PUBLISHED',
                'specificContent' => [
                    'com.linkedin.ugc.ShareContent' => [
                        'shareCommentary' => ['text' => $content],
                        'shareMediaCategory' => 'NONE',
                    ],
                ],
                'visibility' => [
                    'com.linkedin.ugc.MemberNetworkVisibility' => 'PUBLIC',
                ],
            ]);

        $this->assertOk($res, 'Post');

        return $res->json() ?? [];
    }

    private function assertOk(Response $res, string $label): void
    {
        if (! $res->successful()) {
            throw new RuntimeException("{$label} failed [{$res->status()}]: {$res->body()}");
        }
    }
}
