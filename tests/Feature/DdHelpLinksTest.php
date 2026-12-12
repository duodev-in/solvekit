<?php

namespace Tests\Feature;

use App\Models\BugReport;
use App\Models\FeatureRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * DD Help G-07 (DH-04, DH-11): bug reports and feature requests are filed on DD Help with SolveKit
 * pre-selected. The old pages and the private status links redirect there.
 */
class DdHelpLinksTest extends TestCase
{
    use RefreshDatabase;

    private const HELP = 'https://help.example.test';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.dd_help.url' => self::HELP.'/', 'services.dd_help.product' => 'solvekit']);
    }

    public function test_the_old_forms_redirect_to_dd_help(): void
    {
        $this->get('/report-a-bug?page=/math/x')->assertMovedPermanently()
            ->assertRedirect(self::HELP.'/feedback/new?product=solvekit&type=bug');
        $this->get('/request-a-feature')->assertMovedPermanently()
            ->assertRedirect(self::HELP.'/feedback/new?product=solvekit&type=feature');

        $this->post('/report-a-bug', ['subject' => 'x'])->assertStatus(405);
        $this->post('/request-a-feature', ['title' => 'x'])->assertStatus(405);
    }

    public function test_the_footer_and_contact_page_link_dd_help(): void
    {
        $this->get(route('contact.create'))->assertOk()
            ->assertSee('href="'.self::HELP.'/p/solvekit"', false)
            ->assertSee(e(self::HELP.'/feedback/new?product=solvekit&type=bug'), false)
            ->assertSee(e(self::HELP.'/feedback/new?product=solvekit&type=feature'), false)
            ->assertDontSee('/report-a-bug', false)
            ->assertDontSee('/request-a-feature', false);
    }

    public function test_an_old_status_link_opens_the_report_on_dd_help_with_its_key(): void
    {
        $report = new BugReport(['subject' => 'Wrong sign', 'description' => 'D', 'steps' => 'S', 'severity' => 'high']);
        $token = $report->issueStatusToken();
        $report->forceFill(['reference' => 'SK-BUG-12', 'access_key' => 'Abc123'])->save();

        $this->get('/reports/'.$token)->assertRedirect(self::HELP.'/feedback/SK-BUG-12#key=Abc123');
    }

    public function test_a_report_never_filed_goes_to_the_help_home_and_unknown_tokens_are_not_found(): void
    {
        $request = new FeatureRequest(['title' => 'Solar payback', 'description' => 'D', 'importance' => 'low']);
        $token = $request->issueStatusToken();
        $request->save();

        $this->get('/reports/'.$token)->assertRedirect(self::HELP.'/p/solvekit');
        $this->get('/reports/'.str_repeat('a', 40))->assertNotFound();
        $this->get('/reports/short')->assertNotFound();
    }
}
