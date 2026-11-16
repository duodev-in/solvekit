<?php

namespace Tests\Feature;

use App\Services\CalculatorCatalog;
use Tests\TestCase;

/**
 * Every calculator page and every section index must be able to show ads.
 */
class ToolPageAdSlotsTest extends TestCase
{
    /**
     * Placement => AdSense slot id, as rendered by <x-calc.page>.
     */
    private const TOOL_PLACEMENTS = [
        'tool-after-result' => '5880477598',
        'tool-sidebar' => '3525776996',
        'tool-bottom' => '6195252491',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.adsense.enabled' => true,
            'services.adsense.preview' => false,
            'services.adsense.client' => 'ca-pub-1701186115041469',
            'services.adsense.slots' => [
                'display' => '3525776996',
                'in-article' => '5880477598',
                'feed' => '3685559099',
                'multiplex' => '6195252491',
            ],
        ]);
    }

    public function test_every_calculator_page_renders_its_three_ad_slots_and_one_loader(): void
    {
        $checked = 0;

        foreach (CalculatorCatalog::SECTIONS as $sectionKey => $section) {
            foreach (config("{$section['config']}.calculators", []) as $key => $tool) {
                $html = $this->get(route($tool['route_name']))->assertOk()->getContent();
                $label = "[{$sectionKey}: {$key}]";

                foreach (self::TOOL_PLACEMENTS as $placement => $slot) {
                    $this->assertMatchesRegularExpression(
                        '/data-ad-placement="'.$placement.'".*?data-ad-slot="'.$slot.'"/s',
                        $html,
                        "{$label} has no live [{$placement}] ad slot."
                    );
                }

                $this->assertSame(3, substr_count($html, 'data-ad-unit'), "{$label} should render exactly three ad units.");
                $this->assertSame(1, substr_count($html, 'pagead2.googlesyndication.com/pagead/js/adsbygoogle.js'), "{$label} should load AdSense once.");
                $checked++;
            }
        }

        $this->assertSame(app(CalculatorCatalog::class)->total(), $checked);
        $this->assertGreaterThan(3000, $checked);
    }

    public function test_every_section_index_renders_a_multiplex_ad_slot(): void
    {
        foreach (CalculatorCatalog::SECTIONS as $sectionKey => $section) {
            $html = $this->get(route($section['index']))->assertOk()->getContent();

            $this->assertStringContainsString('data-ad-type="multiplex"', $html, "[{$sectionKey}] index has no multiplex ad slot.");
            $this->assertStringContainsString('data-ad-slot="6195252491"', $html, "[{$sectionKey}] index has no live multiplex ad slot.");
        }
    }

    public function test_home_page_renders_feed_and_multiplex_ad_slots(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-ad-placement="home-category-grid"', false)
            ->assertSee('data-ad-placement="home-bottom"', false);
    }
}
