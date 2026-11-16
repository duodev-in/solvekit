<?php

namespace Tests\Feature;

use App\Models\BugReport;
use App\Models\FeatureRequest;
use App\Services\DdManagement\DdManagementClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReportStatusPageTest extends TestCase
{
    use RefreshDatabase;

    private function configureApi(): void
    {
        config(['services.dd_management.token' => 'svc_test', 'services.dd_management.url' => 'https://ddm.test/api/v1']);
        app()->forgetInstance(DdManagementClient::class);
    }

    /**
     * @return array{0: BugReport, 1: string}
     */
    private function deliveredBug(): array
    {
        $report = new BugReport(['subject' => 'Wrong sign', 'description' => 'D', 'steps' => 'S', 'severity' => 'high']);
        $token = $report->issueStatusToken();
        $report->save();
        $report->markDelivered('item-1', ['reference' => 'SK-BUG-12', 'access_key' => 'secret-key']);

        return [$report, $token];
    }

    public function test_the_page_shows_status_and_public_conversation_read_with_the_access_key(): void
    {
        $this->configureApi();
        [, $token] = $this->deliveredBug();
        Http::fake(['ddm.test/api/v1/posts*' => Http::response(['data' => [], 'meta' => []]), 'ddm.test/api/v1/feedback/SK-BUG-12' => Http::response(['data' => [
            'id' => 'item-1', 'reference' => 'SK-BUG-12', 'status' => 'confirmed', 'status_label' => 'Confirmed',
            'messages' => [
                ['id' => 'm1', 'type' => 'reporter', 'body' => 'The sign is wrong.', 'created_at' => '2026-11-16T10:00:00Z'],
                ['id' => 'm2', 'type' => 'staff', 'body' => 'Thanks, <b>we can see it</b>.', 'created_at' => '2026-11-16T11:00:00Z'],
            ],
        ]])]);

        $this->get(route('reports.show', $token))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSeeText('SK-BUG-12')
            ->assertSeeText('Confirmed')
            ->assertSeeText('SolveKit team')
            ->assertSee('Thanks, &lt;b&gt;we can see it&lt;/b&gt;.', false)
            ->assertDontSee('secret-key');

        Http::assertSent(fn (Request $request) => $request->hasHeader('Feedback-Access-Key', 'secret-key') && ! str_contains($request->url(), 'secret-key'));
    }

    public function test_a_report_not_yet_sent_shows_that_it_was_received(): void
    {
        Http::fake();
        $report = new FeatureRequest(['title' => 'Solar payback', 'description' => 'D', 'importance' => 'low']);
        $token = $report->issueStatusToken();
        $report->save();

        $this->withSession(['reportCreated' => true])
            ->get(route('reports.show', $token))
            ->assertOk()
            ->assertSeeText('Feature request')
            ->assertSeeText('Bookmark this page now.')
            ->assertSeeText('Being assigned')
            ->assertDontSee('name="message"', false);

        Http::assertNothingSent();
    }

    public function test_unknown_or_malformed_tokens_are_not_found(): void
    {
        $this->get(route('reports.show', str_repeat('a', 40)))->assertNotFound();
        $this->get(route('reports.show', 'short'))->assertNotFound();
    }

    public function test_an_unavailable_api_still_shows_the_page(): void
    {
        $this->configureApi();
        [, $token] = $this->deliveredBug();
        Http::fake(['*' => Http::response(['error' => ['code' => 'service_unavailable', 'message' => 'x']], 503)]);

        $this->get(route('reports.show', $token))->assertOk()->assertSeeText('could not be loaded right now');
    }

    public function test_a_comment_is_sent_with_the_access_key_and_an_idempotency_key(): void
    {
        $this->configureApi();
        [, $token] = $this->deliveredBug();
        Http::fake([
            'ddm.test/api/v1/feedback/SK-BUG-12/comments' => Http::response(['data' => ['id' => 'm3', 'item' => ['reference' => 'SK-BUG-12']]], 201),
        ]);

        $this->post(route('reports.comments.store', $token), ['message' => 'It also happens with -20.'])
            ->assertRedirect(route('reports.show', $token))
            ->assertSessionHas('toast');

        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/feedback/SK-BUG-12/comments')
            && $request->hasHeader('Feedback-Access-Key', 'secret-key')
            && $request->hasHeader('Idempotency-Key')
            && $request['message'] === 'It also happens with -20.');
    }

    public function test_a_failed_comment_keeps_the_text_and_shows_an_error(): void
    {
        $this->configureApi();
        [, $token] = $this->deliveredBug();
        Http::fake(['*' => Http::response(['error' => ['code' => 'rate_limited', 'message' => 'x']], 429, ['Retry-After' => '0'])]);

        $this->from(route('reports.show', $token))
            ->post(route('reports.comments.store', $token), ['message' => 'More details'])
            ->assertRedirect(route('reports.show', $token))
            ->assertSessionHasErrors('message')
            ->assertSessionHasInput('message', 'More details');
    }
}
