<?php

namespace Tests\Feature;

use App\Services\CalculatorCatalog;
use Tests\TestCase;

class SiteSearchTest extends TestCase
{
    public function test_search_index_lists_every_calculator_with_the_url_its_route_generates(): void
    {
        $response = $this->get(route('search.index'));

        $response->assertOk();
        $response->assertHeader('X-Robots-Tag', 'noindex');
        $this->assertStringContainsString('max-age=3600', (string) $response->headers->get('Cache-Control'));

        $index = $response->json();
        $paths = collect($index['tools'])->map(fn (array $tool) => $index['categories'][$tool[3]][2].'/'.$tool[2]);

        $expected = collect(CalculatorCatalog::SECTIONS)
            ->flatMap(fn (array $section) => collect(config("{$section['config']}.calculators", []))->pluck('route_name'))
            ->map(fn (string $routeName) => route($routeName, [], false));

        $this->assertSame($expected->count(), $paths->count());
        $this->assertSame([], $expected->diff($paths)->values()->all(), 'Calculators missing from the search index.');
        $this->assertSame([], $paths->diff($expected)->values()->all(), 'Search index paths that are not calculators.');
        $this->assertSame($paths->count(), $paths->unique()->count(), 'Search index lists a calculator twice.');
    }

    public function test_search_index_entries_carry_a_title_section_and_category(): void
    {
        $index = $this->get(route('search.index'))->json();

        $this->assertSame(collect(CalculatorCatalog::SECTIONS)->pluck('title')->all(), $index['sections']);

        foreach ($index['categories'] as [$title, $sectionIndex, $basePath]) {
            $this->assertNotSame('', $title);
            $this->assertArrayHasKey($sectionIndex, $index['sections']);
            $this->assertStringStartsWith('/', $basePath);
        }

        foreach ($index['tools'] as [$title, , $slug, $categoryIndex]) {
            $this->assertNotSame('', $title);
            $this->assertNotSame('', $slug);
            $this->assertArrayHasKey($categoryIndex, $index['categories']);
        }
    }

    public function test_search_index_answers_not_modified_when_the_etag_matches(): void
    {
        $etag = $this->get(route('search.index'))->headers->get('ETag');

        $this->assertNotEmpty($etag);
        $this->get(route('search.index'), ['If-None-Match' => $etag])->assertStatus(304);
    }

    public function test_search_box_is_in_the_navbar_of_tool_section_and_form_pages(): void
    {
        $toolRoute = collect(config('math.calculators'))->pluck('route_name')->first();

        foreach ([route($toolRoute), route('math.index'), route('contact.create')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('id="nav-search"', false)
                ->assertSee('id="nav-search-mobile"', false)
                ->assertSee('data-search-toggle', false);
        }
    }

    public function test_section_index_has_a_filter_over_its_own_calculators(): void
    {
        $response = $this->get(route('math.index'));
        $count = count(config('math.calculators'));

        $response->assertOk();
        $response->assertSee('data-tool-filter', false);
        $response->assertSee('data-filter-empty', false);
        $response->assertSeeText(number_format($count).' calculators');
        $this->assertSame($count, substr_count($response->getContent(), 'data-filter-item data-filter-text='));
    }
}
