<?php

namespace Tests\Feature;

use App\Filament\Pages\Analytics;
use App\Filament\Widgets\AccountStats;
use App\Filament\Widgets\GoogleAnalyticsStats;
use App\Filament\Widgets\JobPageEngagement;
use App\Filament\Widgets\SignupsChart;
use App\Filament\Widgets\TopTrafficSources;
use App\Models\GoogleAnalyticsConnection;
use App\Models\User;
use App\Services\GoogleAnalytics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AnalyticsAdminTest extends TestCase
{
    use RefreshDatabase;

    private ?string $keyFile = null;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::factory()->create(['created_at' => now()->subDays(60)]);
        $admin->assignRole(Role::findOrCreate(User::ADMIN_ROLE));
        $this->signInToAdmin($admin);

        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        if ($this->keyFile !== null) {
            @unlink($this->keyFile);
        }

        parent::tearDown();
    }

    /**
     * Point the app at a GA4 property with a freshly generated service account key.
     */
    private function connectGoogleAnalytics(): void
    {
        $privateKey = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($privateKey, $pem);

        $this->keyFile = tempnam(sys_get_temp_dir(), 'ga-key');
        file_put_contents($this->keyFile, json_encode([
            'type' => 'service_account',
            'client_email' => 'reports@jra-test.iam.gserviceaccount.com',
            'private_key' => $pem,
        ]));

        config([
            'services.google_analytics.property_id' => '123456789',
            'services.google_analytics.credentials' => $this->keyFile,
        ]);
    }

    /**
     * A runReport response with the given dimension and metric names and rows of values.
     *
     * @param  list<string>  $dimensions
     * @param  list<string>  $metrics
     * @param  list<list<string>>  $rows
     * @return array<string, mixed>
     */
    private static function report(array $dimensions, array $metrics, array $rows): array
    {
        return [
            'dimensionHeaders' => array_map(fn (string $name): array => ['name' => $name], $dimensions),
            'metricHeaders' => array_map(fn (string $name): array => ['name' => $name, 'type' => 'TYPE_INTEGER'], $metrics),
            'rows' => array_map(fn (array $values): array => [
                'dimensionValues' => array_map(fn (string $value): array => ['value' => $value], array_slice($values, 0, count($dimensions))),
                'metricValues' => array_map(fn (string $value): array => ['value' => $value], array_slice($values, count($dimensions))),
            ], $rows),
        ];
    }

    public function test_the_analytics_page_opens_with_all_widgets_before_google_analytics_is_connected(): void
    {
        $this->get(Analytics::getUrl())
            ->assertOk()
            ->assertSeeLivewire(AccountStats::class)
            ->assertSeeLivewire(SignupsChart::class)
            ->assertSeeLivewire(GoogleAnalyticsStats::class)
            ->assertSeeLivewire(JobPageEngagement::class);

        Livewire::test(GoogleAnalyticsStats::class)
            ->assertSee('Not available')
            ->assertSee('GA_PROPERTY_ID');

        Livewire::test(TopTrafficSources::class)->assertSee('GA_PROPERTY_ID');
    }

    public function test_account_stats_count_sign_ups(): void
    {
        User::factory()->count(3)->create();
        User::factory()->create(['created_at' => now()->subDays(3)]);
        User::factory()->create(['created_at' => now()->subDays(20)]);
        User::factory()->create(['created_at' => now()->subDays(10), 'disabled_at' => now()]);

        Livewire::test(AccountStats::class)
            ->assertSee('Total accounts')
            ->assertSee('7')
            ->assertSee('1 admins · 1 disabled')
            ->assertSee('New today');

        $signups = SignupsChart::dailySignups(30);

        $this->assertCount(30, $signups);
        $this->assertSame(3, $signups[today()->toDateString()]);
        $this->assertSame(1, $signups[today()->subDays(3)->toDateString()]);
        $this->assertSame(6, array_sum($signups));
    }

    public function test_reports_are_read_from_the_ga4_data_api_with_the_service_account(): void
    {
        $this->connectGoogleAnalytics();

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'ya29.test', 'expires_in' => 3599]),
            'analyticsdata.googleapis.com/*' => Http::sequence()
                ->push(self::report([], ['activeUsers', 'newUsers', 'sessions', 'screenPageViews', 'userEngagementDuration', 'engagedSessions'], [['1200', '900', '1500', '4800', '96000', '1050']]))
                ->push(self::report(['pagePath', 'pageTitle'], ['screenPageViews', 'activeUsers', 'userEngagementDuration'], [
                    ['/jobs/flutter-developer-acme', 'Flutter Developer at Acme · JobsRightAway', '300', '250', '27000'],
                ])),
        ]);

        Livewire::test(GoogleAnalyticsStats::class)
            ->assertSee('1,200')
            ->assertSee('900 new')
            ->assertSee('4,800')
            ->assertSee('1m 20s')
            ->assertSee('70%');

        Livewire::test(JobPageEngagement::class)
            ->assertSee('Flutter Developer at Acme')
            ->assertDontSee('· JobsRightAway')
            ->assertSee('1m 30s');

        Http::assertSent(function (Request $request): bool {
            if ($request->url() !== 'https://oauth2.googleapis.com/token') {
                return false;
            }

            [$header, $claims] = array_map(fn (string $part): array => json_decode(base64_decode(strtr($part, '-_', '+/')), true), array_slice(explode('.', $request['assertion']), 0, 2));

            return $request['grant_type'] === 'urn:ietf:params:oauth:grant-type:jwt-bearer'
                && $header['alg'] === 'RS256'
                && $claims['iss'] === 'reports@jra-test.iam.gserviceaccount.com'
                && $claims['scope'] === 'https://www.googleapis.com/auth/analytics.readonly';
        });

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://analyticsdata.googleapis.com/v1beta/properties/123456789:runReport'
            && $request->hasHeader('Authorization', 'Bearer ya29.test'));

        // One token for both reports.
        Http::assertSentCount(3);
    }

    public function test_reports_are_cached(): void
    {
        $this->connectGoogleAnalytics();

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'ya29.test', 'expires_in' => 3599]),
            'analyticsdata.googleapis.com/*' => Http::response(self::report(['sessionSourceMedium'], ['sessions', 'activeUsers', 'engagedSessions'], [['google / organic', '40', '35', '30']])),
        ]);

        $first = app(GoogleAnalytics::class)->topSources(28);
        $second = app(GoogleAnalytics::class)->topSources(28);

        $this->assertSame([['source' => 'google / organic', 'sessions' => 40, 'users' => 35, 'engaged_sessions' => 30]], $first);
        $this->assertSame($first, $second);
        Http::assertSentCount(2);
    }

    public function test_a_google_error_is_shown_instead_of_breaking_the_page(): void
    {
        $this->connectGoogleAnalytics();

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'ya29.test', 'expires_in' => 3599]),
            'analyticsdata.googleapis.com/*' => Http::response(['error' => ['code' => 403, 'message' => 'User does not have sufficient permissions for this property.']], 403),
        ]);

        Livewire::test(GoogleAnalyticsStats::class)
            ->assertSee('Not available')
            ->assertSee('sufficient permissions');
    }

    /**
     * Set a GA4 property and an OAuth client, so an admin can connect their own Google account.
     */
    private function configureOAuthClient(): void
    {
        config([
            'services.google_analytics.property_id' => '123456789',
            'services.google_analytics.oauth_client_id' => 'client-123.apps.googleusercontent.com',
            'services.google_analytics.oauth_client_secret' => 'secret-abc',
        ]);
    }

    private static function idToken(string $email): string
    {
        $encode = fn (array $part): string => rtrim(strtr(base64_encode(json_encode($part)), '+/', '-_'), '=');

        return $encode(['alg' => 'RS256']).'.'.$encode(['email' => $email]).'.signature';
    }

    public function test_connect_sends_the_admin_to_google_sign_in_for_read_only_analytics(): void
    {
        $this->configureOAuthClient();

        Livewire::test(Analytics::class)
            ->assertActionVisible('connectGoogleAnalytics')
            ->assertActionHidden('disconnectGoogleAnalytics');

        $response = $this->get(route('filament.admin.google-analytics.connect'));

        $response->assertRedirect();
        parse_str((string) parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);

        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $response->headers->get('Location'));
        $this->assertSame('client-123.apps.googleusercontent.com', $query['client_id']);
        $this->assertSame(route('filament.admin.google-analytics.callback'), $query['redirect_uri']);
        $this->assertSame('offline', $query['access_type']);
        $this->assertStringContainsString('https://www.googleapis.com/auth/analytics.readonly', $query['scope']);
        $this->assertSame(session('google-analytics.oauth-state'), $query['state']);
    }

    public function test_the_connect_button_is_hidden_without_an_oauth_client(): void
    {
        Livewire::test(Analytics::class)->assertActionHidden('connectGoogleAnalytics');

        Livewire::test(GoogleAnalyticsStats::class)->assertSee('GA_PROPERTY_ID');

        config(['services.google_analytics.property_id' => '123456789']);

        Livewire::test(TopTrafficSources::class)->assertSee('GA_OAUTH_CLIENT_ID');
    }

    public function test_the_callback_saves_the_refresh_token_encrypted_and_reports_use_it(): void
    {
        $this->configureOAuthClient();

        Http::fake([
            'oauth2.googleapis.com/token' => Http::sequence()
                ->push([
                    'access_token' => 'ya29.first',
                    'expires_in' => 3599,
                    'refresh_token' => '1//refresh-token',
                    'scope' => 'openid https://www.googleapis.com/auth/userinfo.email https://www.googleapis.com/auth/analytics.readonly',
                    'id_token' => self::idToken('owner@gmail.com'),
                ])
                ->push(['access_token' => 'ya29.refreshed', 'expires_in' => 3599]),
            'analyticsdata.googleapis.com/*' => Http::response(self::report(['country'], ['activeUsers', 'screenPageViews'], [['India', '70', '210']])),
        ]);

        $this->withSession(['google-analytics.oauth-state' => 'state-xyz'])
            ->get(route('filament.admin.google-analytics.callback', ['state' => 'state-xyz', 'code' => '4/code']))
            ->assertRedirect(Analytics::getUrl());

        $connection = GoogleAnalyticsConnection::current();
        $this->assertSame('owner@gmail.com', $connection->google_email);
        $this->assertSame('1//refresh-token', $connection->refresh_token);
        $this->assertNotSame('1//refresh-token', DB::table('google_analytics_connections')->value('refresh_token'));

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://oauth2.googleapis.com/token'
            && $request['grant_type'] === 'authorization_code'
            && $request['code'] === '4/code'
            && $request['client_secret'] === 'secret-abc'
            && $request['redirect_uri'] === route('filament.admin.google-analytics.callback'));

        $analytics = app(GoogleAnalytics::class);
        $this->assertSame('oauth', $analytics->credentialSource());
        $this->assertSame([['country' => 'India', 'users' => 70, 'page_views' => 210]], $analytics->topCountries(28));

        // The access token from the sign-in is reused, so no refresh is needed yet.
        Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), 'https://analyticsdata.googleapis.com/')
            && $request->hasHeader('Authorization', 'Bearer ya29.first'));

        $this->assertStringContainsString('owner@gmail.com', Livewire::test(Analytics::class)->instance()->getSubheading());
    }

    public function test_the_callback_refuses_a_state_that_did_not_start_here(): void
    {
        $this->configureOAuthClient();

        $this->withSession(['google-analytics.oauth-state' => 'state-xyz'])
            ->get(route('filament.admin.google-analytics.callback', ['state' => 'forged', 'code' => '4/code']))
            ->assertRedirect(Analytics::getUrl());

        $this->assertNull(GoogleAnalyticsConnection::current());
        Http::assertNothingSent();
    }

    public function test_only_admins_can_connect_google_analytics(): void
    {
        $this->configureOAuthClient();
        $this->actingAs(User::factory()->create());

        $this->get(route('filament.admin.google-analytics.connect'))->assertForbidden();
    }

    public function test_the_connected_account_is_preferred_over_the_service_account_and_a_revoked_sign_in_asks_to_reconnect(): void
    {
        $this->connectGoogleAnalytics();
        $this->configureOAuthClient();
        GoogleAnalyticsConnection::create(['google_email' => 'owner@gmail.com', 'refresh_token' => '1//old']);

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['error' => 'invalid_grant', 'error_description' => 'Token has been expired or revoked.'], 400),
        ]);

        Livewire::test(GoogleAnalyticsStats::class)
            ->assertSee('Not available')
            ->assertSee('Reconnect Google Analytics');

        Http::assertSent(fn (Request $request): bool => $request['grant_type'] === 'refresh_token' && $request['refresh_token'] === '1//old');
    }

    public function test_disconnect_revokes_and_forgets_the_google_account(): void
    {
        $this->configureOAuthClient();
        GoogleAnalyticsConnection::create(['google_email' => 'owner@gmail.com', 'refresh_token' => '1//old']);

        Http::fake(['oauth2.googleapis.com/revoke' => Http::response()]);

        Livewire::test(Analytics::class)
            ->assertActionVisible('disconnectGoogleAnalytics')
            ->callAction('disconnectGoogleAnalytics');

        $this->assertNull(GoogleAnalyticsConnection::current());
        $this->assertFalse(app(GoogleAnalytics::class)->canReport());
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://oauth2.googleapis.com/revoke' && $request['token'] === '1//old');
    }
}
