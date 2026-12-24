<?php

namespace Tests\Feature;

use App\Enums\JobCategory;
use App\Models\JobListing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchHelpTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_names_of_a_city_find_the_same_jobs(): void
    {
        JobListing::factory()->create(['title' => 'Old Name Role', 'location' => 'Bangalore, India']);
        JobListing::factory()->create(['title' => 'New Name Role', 'location' => 'Bengaluru, Karnataka']);

        foreach (['bangalore', 'Bengaluru'] as $location) {
            $found = JobListing::active()->filter(['location' => $location])->count();
            $this->assertSame(2, $found, $location);
        }
    }

    public function test_symbols_alone_find_nothing(): void
    {
        JobListing::factory()->create(['title' => 'Visible Role']);

        $this->get('/jobs?q=%25')->assertOk()->assertDontSee('Visible Role');
        $this->getJson(route('search.suggestions', ['q' => '%%']))->assertOk()->assertDontSee('Visible Role');
    }

    public function test_a_misspelled_search_offers_the_corrected_one(): void
    {
        $this->get('/jobs?q=softwre+enginer')->assertOk()->assertSee('Did you mean')->assertSee('software engineer');
        $this->get('/jobs?q=zzqqxxyy')->assertOk()->assertDontSee('Did you mean');
    }

    public function test_filter_counts_only_show_on_the_unfiltered_list(): void
    {
        JobListing::factory()->create(['category' => JobCategory::Engineering]);

        $label = JobCategory::Engineering->label();
        $this->get('/jobs')->assertSee($label.' (1)');
        $this->get('/jobs?q=backend')->assertDontSee($label.' (1)');
    }

    public function test_the_sort_menu_knows_its_default(): void
    {
        $this->get('/jobs')->assertSee('data-default-sort="recommended"', false);
        $this->get('/jobs?q=php')->assertSee('data-default-sort="relevant"', false);
    }

    public function test_page_numbers_past_the_end_are_not_indexed(): void
    {
        JobListing::factory()->create();

        $this->get('/jobs?page=99')->assertOk()->assertSee('noindex, follow', false);
        $this->get('/jobs')->assertDontSee('noindex, follow', false);
    }

    public function test_jobs_outside_tech_stay_off_the_home_page(): void
    {
        JobListing::factory()->count(3)->create();
        JobListing::factory()->create(['title' => 'Director, Beauty', 'category' => JobCategory::Other]);

        $this->get('/')->assertOk()->assertDontSee('Director, Beauty');
    }
}
