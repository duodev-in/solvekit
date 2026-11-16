<?php

namespace Tests\Feature;

use App\Services\CalculatorCatalog;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_home_page_shows_counts_taken_from_the_calculator_configs(): void
    {
        $catalog = app(CalculatorCatalog::class);
        $total = collect(CalculatorCatalog::SECTIONS)->sum(fn (array $section) => count(config("{$section['config']}.calculators", [])));

        $this->assertSame($total, $catalog->total());

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('data-count-to="'.$total.'"', false);
        $response->assertSeeText(number_format($total).' free calculators');
        $response->assertSee('<title>SolveKit - '.number_format($total).' Free Online Calculators and Converters</title>', false);
    }

    public function test_home_page_links_to_every_section_with_its_own_count(): void
    {
        $response = $this->get(route('home'));

        foreach (app(CalculatorCatalog::class)->sections() as $section) {
            $response->assertSee('href="'.$section['url'].'"', false);
            $response->assertSeeText($section['title']);
            $response->assertSeeText('See all '.number_format($section['count']));

            foreach (array_slice($section['categories'], 0, 3) as $category) {
                $response->assertSee('href="'.e($category['url']).'"', false);
            }
        }
    }

    public function test_every_section_has_a_description_and_icon_for_the_home_page(): void
    {
        foreach (array_keys(CalculatorCatalog::SECTIONS) as $key) {
            $this->assertNotEmpty(config("home.sections.{$key}.description"), "Section [{$key}] has no home page description.");
            $this->assertNotEmpty(config("home.sections.{$key}.icon"), "Section [{$key}] has no home page icon.");
        }
    }

    public function test_every_featured_tool_is_a_registered_calculator_and_is_linked(): void
    {
        $response = $this->get(route('home'));
        $groups = config('home.featured');

        $this->assertNotEmpty($groups);

        foreach ($groups as $group) {
            $response->assertSeeText($group['title']);

            foreach ($group['tools'] as $routeName) {
                $this->assertTrue(Route::has($routeName), "Featured tool [{$routeName}] is not a registered route.");
                $this->assertNotNull(app(CalculatorCatalog::class)->forRoute($routeName), "Featured tool [{$routeName}] is not in a calculator config.");
                $response->assertSee('href="'.route($routeName).'"', false);
            }
        }
    }

    public function test_hero_converter_uses_the_shared_unit_tables_and_links_to_real_tools(): void
    {
        $response = $this->get(route('home'));
        $response->assertSee('data-home-converter', false);

        foreach (config('home.converter') as $quantity) {
            $units = config("units.{$quantity['table']}");

            $this->assertIsArray($units, "Unit table [{$quantity['table']}] does not exist.");
            $this->assertArrayHasKey($quantity['from'], $units);
            $this->assertArrayHasKey($quantity['to'], $units);
            $this->assertTrue(Route::has($quantity['route']), "Converter route [{$quantity['route']}] is not registered.");
            $response->assertSee('data-conv-quantity="'.$quantity['table'].'"', false);
        }
    }

    public function test_home_page_makes_no_claims_it_cannot_back_up(): void
    {
        $response = $this->get(route('home'));

        foreach (['99.9%', 'Trusted by', 'thousands of professionals', 'worldwide', 'Version 2.1', '100+'] as $claim) {
            $response->assertDontSeeText($claim);
        }
    }

    public function test_home_page_has_search_and_structured_data(): void
    {
        $response = $this->get(route('home'));

        $response->assertSee('id="hero-search"', false);
        $response->assertSee('id="nav-search"', false);
        $response->assertSee('data-index-url="'.route('search.index', [], false).'"', false);
        $response->assertSee('"@type":"WebSite"', false);
        $response->assertSee('"@type":"ItemList"', false);
    }

    public function test_legal_links_appear_in_the_footer_only_when_configured(): void
    {
        config(['home.legal' => ['Privacy Policy' => null, 'Terms of Service' => '']]);
        $this->get(route('home'))->assertDontSeeText('Privacy Policy')->assertDontSeeText('Terms of Service');

        config(['home.legal' => ['Privacy Policy' => 'https://legal.example.test/privacy', 'Terms of Service' => null]]);
        $this->get(route('home'))
            ->assertSee('href="https://legal.example.test/privacy"', false)
            ->assertSeeText('Privacy Policy')
            ->assertDontSeeText('Terms of Service');
    }
}
