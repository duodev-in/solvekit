<?php

namespace Tests\Feature;

use App\Jobs\DeliverToDdManagement;
use App\Models\BugReport;
use App\Models\ContactMessage;
use App\Models\FeatureRequest;
use App\Services\DdManagement\DdManagementClient;
use App\Services\DdManagement\DdManagementException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class DdManagementSubmissionsTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'svc_test0000000000000000000000000000000000000000000000000000000000';

    private function configureApi(): void
    {
        config(['services.dd_management.token' => self::TOKEN, 'services.dd_management.url' => 'https://ddm.test/api/v1']);
        app()->forgetInstance(DdManagementClient::class);
    }

    public function test_forms_render_with_their_fields_and_a_honeypot(): void
    {
        $this->get(route('contact.create'))->assertOk()->assertSee('name="website"', false)->assertSee('name="message"', false);
        $this->get(route('feature-request.create'))->assertOk()->assertSee('name="use_case"', false)->assertSee('name="importance"', false);
        $this->get(route('report-bug.create'))->assertOk()->assertSee('name="steps"', false)->assertSee('name="severity"', false);
    }

    public function test_a_calculator_link_fills_in_the_page_address_on_the_bug_form(): void
    {
        $this->get(route('report-bug.create', ['page' => '/math/percentages/percentage-calculator']))
            ->assertSee('value="'.url('/math/percentages/percentage-calculator').'"', false);

        $this->get(route('report-bug.create', ['page' => 'https://evil.example/x']))
            ->assertDontSee('evil.example');
    }

    public function test_contact_message_is_sent_with_idempotency_key_and_visitor_context(): void
    {
        $this->configureApi();
        Http::fake(['ddm.test/api/v1/contact-submissions' => Http::response(['data' => [
            'id' => 'ddm-contact-1', 'classification' => 'clean', 'product' => ['slug' => 'solvekit', 'name' => 'SolveKit'], 'received_at' => '2026-11-16T10:00:00Z',
        ]], 201)]);

        $this->withHeaders(['User-Agent' => 'TestBrowser/1.0', 'Referer' => route('contact.create')])
            ->post(route('contact.store'), [
                'name' => 'Jane Contact',
                'email' => 'jane@example.com',
                'subject' => 'Partnership',
                'message' => 'We would like to embed a calculator.',
                'website' => '',
            ])
            ->assertRedirect(route('contact.create'))
            ->assertSessionHas('toast');

        $message = ContactMessage::sole();

        Http::assertSent(fn (Request $request) => $request->url() === 'https://ddm.test/api/v1/contact-submissions'
            && $request->hasHeader('Authorization', 'Bearer '.self::TOKEN)
            && $request->header('Idempotency-Key')[0] === $message->idempotency_key
            && $request['client_user_agent'] === 'TestBrowser/1.0'
            && $request['source_url'] === route('contact.create')
            && $request['email'] === 'jane@example.com'
            && ! isset($request['website']));

        $this->assertSame(ContactMessage::DELIVERY_SENT, $message->delivery_status);
        $this->assertSame('ddm-contact-1', $message->ddm_id);
        $this->assertNull($message->client_ip, 'The visitor IP is cleared once sent.');
        $this->assertNull($message->client_user_agent);
    }

    public function test_a_filled_honeypot_is_forwarded_so_dd_management_marks_it_as_spam(): void
    {
        $this->configureApi();
        Http::fake(['*' => Http::response(['data' => ['id' => 'x', 'classification' => 'spam', 'received_at' => 'now']], 201)]);

        $this->post(route('contact.store'), ['name' => 'Bot', 'email' => 'bot@example.com', 'subject' => 'Hi', 'message' => 'Buy now', 'website' => 'http://spam.example']);

        Http::assertSent(fn (Request $request) => $request['website'] === 'http://spam.example');
    }

    public function test_without_a_token_submissions_wait_in_the_outbox(): void
    {
        Http::fake();

        $this->post(route('contact.store'), ['name' => 'Jane', 'email' => 'jane@example.com', 'subject' => 'Hi', 'message' => 'Hello there'])
            ->assertRedirect();

        Http::assertNothingSent();
        $this->assertSame(ContactMessage::DELIVERY_PENDING, ContactMessage::sole()->delivery_status);
        $this->assertNotNull(ContactMessage::sole()->client_ip, 'Kept until it can be sent.');
    }

    public function test_bug_report_is_filed_as_an_anonymous_feedback_item_and_keeps_the_access_key_encrypted(): void
    {
        $this->configureApi();
        Http::fake(['ddm.test/api/v1/feedback' => Http::response(['data' => [
            'id' => 'item-1', 'reference' => 'SK-BUG-12', 'type' => 'bug', 'status' => 'new', 'access_key' => 'secret-access-key',
        ]], 201)]);

        $response = $this->post(route('report-bug.store'), [
            'page_url' => url('/math/percentages/percentage-calculator'),
            'subject' => 'Percentage of a negative number',
            'description' => 'The result has the wrong sign.',
            'steps' => "1. Enter -15\n2. Enter 80",
            'expected_result' => '-12',
            'actual_result' => '12',
            'severity' => 'critical',
            'email' => 'jane@example.com',
        ]);

        $report = BugReport::sole();
        $response->assertRedirectContains('/reports/');

        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/feedback')
            && $request->hasHeader('Idempotency-Key', $report->idempotency_key)
            && $request['type'] === 'bug'
            && $request['title'] === 'Percentage of a negative number'
            && $request['severity'] === 'critical'
            && $request['environment']['page_url'] === url('/math/percentages/percentage-calculator')
            && $request['requester_email'] === 'jane@example.com'
            && ! isset($request['requester_ref']));

        $this->assertSame('SK-BUG-12', $report->reference);
        $this->assertSame('secret-access-key', $report->access_key);
        $this->assertNotSame('secret-access-key', DB::table('bug_reports')->value('access_key'));
        $this->assertSame(64, strlen((string) $report->status_token_hash));
    }

    public function test_feature_request_is_filed_with_use_case_and_importance(): void
    {
        $this->configureApi();
        Http::fake(['*' => Http::response(['data' => ['id' => 'item-2', 'reference' => 'SK-FR-3', 'access_key' => 'k']], 201)]);

        $this->post(route('feature-request.store'), [
            'title' => 'Solar payback calculator',
            'description' => 'Years until panels pay for themselves.',
            'use_case' => 'Deciding whether to install panels.',
            'importance' => 'high',
        ])->assertRedirectContains('/reports/');

        Http::assertSent(fn (Request $request) => $request['type'] === 'feature' && $request['use_case'] === 'Deciding whether to install panels.' && $request['importance'] === 'high');
        $this->assertSame('SK-FR-3', FeatureRequest::sole()->reference);
    }

    public function test_bug_reports_are_validated_with_the_api_limits(): void
    {
        Http::fake();

        $this->post(route('report-bug.store'), ['subject' => str_repeat('a', 201), 'description' => '', 'steps' => '', 'severity' => 'urgent', 'page_url' => 'javascript:alert(1)'])
            ->assertSessionHasErrors(['subject', 'description', 'steps', 'severity', 'page_url']);

        $this->assertSame(0, BugReport::count());
    }

    public function test_a_permanent_api_error_marks_the_submission_failed(): void
    {
        $this->configureApi();
        Http::fake(['*' => Http::response(['error' => ['code' => 'validation_failed', 'message' => 'x', 'details' => ['fields' => ['email' => ['bad']]]]], 422)]);

        $message = ContactMessage::create(['name' => 'J', 'email' => 'j@example.com', 'subject' => 'S', 'message' => 'M']);
        (new DeliverToDdManagement($message))->handle(app(DdManagementClient::class));

        $this->assertSame(ContactMessage::DELIVERY_FAILED, $message->fresh()->delivery_status);
        $this->assertSame('validation_failed', $message->fresh()->delivery_error);
    }

    public function test_a_temporary_api_error_is_retried_with_the_same_key(): void
    {
        $this->configureApi();
        Http::fake(['*' => Http::response(['error' => ['code' => 'service_unavailable', 'message' => 'x']], 503)]);

        $message = ContactMessage::create(['name' => 'J', 'email' => 'j@example.com', 'subject' => 'S', 'message' => 'M']);

        try {
            (new DeliverToDdManagement($message))->handle(app(DdManagementClient::class));
            $this->fail('A temporary error must be thrown so the queue retries the job.');
        } catch (DdManagementException $e) {
            $this->assertTrue($e->isRetryable());
        }

        $this->assertSame(ContactMessage::DELIVERY_PENDING, $message->fresh()->delivery_status);
        $this->assertSame('service_unavailable', $message->fresh()->delivery_error);
        Http::assertSent(fn (Request $request) => $request->hasHeader('Idempotency-Key', $message->idempotency_key));
    }

    public function test_the_last_failed_attempt_marks_the_submission_failed(): void
    {
        $message = ContactMessage::create(['name' => 'J', 'email' => 'j@example.com', 'subject' => 'S', 'message' => 'M']);

        (new DeliverToDdManagement($message))->failed(new DdManagementException('connection_failed', 'down', 0));

        $this->assertSame(ContactMessage::DELIVERY_FAILED, $message->fresh()->delivery_status);
    }

    public function test_the_deliver_command_queues_waiting_and_optionally_failed_rows(): void
    {
        $this->configureApi();
        Queue::fake();

        $pending = ContactMessage::create(['name' => 'J', 'email' => 'j@example.com', 'subject' => 'S', 'message' => 'M']);
        $failed = BugReport::create(['subject' => 'S', 'description' => 'D', 'steps' => 'x', 'severity' => 'low']);
        $failed->markDeliveryFailed('server_error');
        $legacy = FeatureRequest::create(['title' => 'T', 'description' => 'D', 'importance' => 'low']);
        $legacy->forceFill(['delivery_status' => FeatureRequest::DELIVERY_LOCAL_ONLY])->save();

        $this->artisan('submissions:deliver', ['--older-than' => 0])->assertSuccessful();
        Queue::assertPushed(DeliverToDdManagement::class, 1);

        $this->artisan('submissions:deliver', ['--older-than' => 0, '--failed' => true])->assertSuccessful();
        Queue::assertPushed(DeliverToDdManagement::class, 3);
        $this->assertSame(BugReport::DELIVERY_PENDING, $failed->fresh()->delivery_status);
        $this->assertSame(FeatureRequest::DELIVERY_LOCAL_ONLY, $legacy->fresh()->delivery_status, 'Rows from before DD Management are never sent.');
        $this->assertSame(ContactMessage::DELIVERY_PENDING, $pending->fresh()->delivery_status);
    }

    public function test_the_deliver_command_does_nothing_without_a_token(): void
    {
        Queue::fake();
        ContactMessage::create(['name' => 'J', 'email' => 'j@example.com', 'subject' => 'S', 'message' => 'M']);

        $this->artisan('submissions:deliver', ['--older-than' => 0])->assertSuccessful();

        Queue::assertNothingPushed();
    }
}
