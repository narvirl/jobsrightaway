<?php

namespace Tests\Feature;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CanonicalUrlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'https://jobs.example.test']);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function otherAddresses(): array
    {
        return [
            'www' => ['https://www.jobs.example.test/jobs?q=php', 'https://jobs.example.test/jobs?q=php'],
            'www home' => ['https://www.jobs.example.test', 'https://jobs.example.test'],
        ];
    }

    #[DataProvider('otherAddresses')]
    public function test_other_addresses_move_to_the_main_one(string $from, string $to): void
    {
        $this->get($from)->assertStatus(301)->assertHeader('Location', $to);
    }

    public function test_a_trailing_slash_is_dropped_and_the_query_kept(): void
    {
        $this->requestUri('/jobs/?q=php')->assertStatus(301)->assertHeader('Location', 'https://jobs.example.test/jobs?q=php');
    }

    public function test_the_install_folder_never_shows(): void
    {
        $this->requestUri('/release/public/companies', '/release/public/index.php')
            ->assertStatus(301)->assertHeader('Location', 'https://jobs.example.test/companies');
    }

    public function test_double_slashes_cannot_lead_to_another_site(): void
    {
        $location = (string) $this->requestUri('//evil.example/')->headers->get('Location');

        $this->assertStringStartsWith('https://jobs.example.test/', $location);
    }

    public function test_the_main_address_is_not_redirected(): void
    {
        $this->requestUri('/')->assertOk();
        $this->requestUri('/jobs', '/release/public/index.php')->assertOk();
    }

    public function test_every_page_carries_the_security_headers(): void
    {
        $this->get('https://jobs.example.test/about')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Strict-Transport-Security');
    }

    /**
     * Send the address exactly as a browser would; the test client's get() trims slashes itself.
     */
    private function requestUri(string $uri, string $script = '/index.php'): TestResponse
    {
        $request = Request::create('https://jobs.example.test/');
        $request->server->add([
            'REQUEST_URI' => $uri, 'SCRIPT_NAME' => $script, 'SCRIPT_FILENAME' => '/srv'.$script,
            'QUERY_STRING' => (string) parse_url('https://x.test'.$uri, PHP_URL_QUERY),
        ]);

        return $this->createTestResponse($this->app->make(Kernel::class)->handle($request), $request);
    }
}
