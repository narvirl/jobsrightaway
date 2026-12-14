<?php

namespace Tests\Feature;

use App\Filament\Pages\Analytics;
use App\Filament\Widgets\AccountStats;
use App\Filament\Widgets\GoogleAnalyticsStats;
use App\Filament\Widgets\JobPageEngagement;
use App\Filament\Widgets\SignupsChart;
use App\Filament\Widgets\TopTrafficSources;
use App\Models\User;
use App\Services\GoogleAnalytics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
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
        $this->actingAs($admin);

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
}
