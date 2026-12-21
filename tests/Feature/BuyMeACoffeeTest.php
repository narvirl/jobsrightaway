<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuyMeACoffeeTest extends TestCase
{
    use RefreshDatabase;

    public function test_footer_and_about_page_link_to_buy_me_a_coffee_when_set(): void
    {
        config(['seo.coffee_url' => 'https://buymeacoffee.com/example']);

        $content = $this->get(route('about'))->assertOk()->getContent();

        $this->assertSame(2, substr_count($content, 'href="https://buymeacoffee.com/example"'));
        $this->assertStringContainsString('☕ Buy me a coffee', $content);
    }

    public function test_no_coffee_button_without_a_link(): void
    {
        config(['seo.coffee_url' => null]);

        $this->get(route('about'))->assertOk()->assertDontSee('Buy me a coffee');
    }
}
