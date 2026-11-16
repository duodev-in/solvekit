<?php

namespace App\Http\Controllers;

use App\Models\BugReport;
use App\Models\FeatureRequest;
use App\Services\DdManagement\DdManagementClient;
use App\Services\DdManagement\DdManagementException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The private page of one bug report or feature request (/reports/{token}): its status and the public
 * conversation from DD Management, and a box to add a comment. The token in the URL is the only key.
 */
class ReportStatusController extends Controller
{
    public function __construct(private DdManagementClient $client) {}

    public function show(string $token): View
    {
        $report = $this->findReport($token);
        $item = null;
        $loadFailed = false;

        if ($report->reference && $report->access_key) {
            try {
                $item = $this->client->feedbackItem($report->reference, $report->access_key);
            } catch (DdManagementException $e) {
                $loadFailed = true;

                if (! $e->isRetryable()) {
                    report($e);
                }
            }
        }

        return view('reports.show', [
            'token' => $token,
            'report' => $report,
            'item' => $item,
            'loadFailed' => $loadFailed,
            'kind' => $report->feedbackType() === 'bug' ? 'Bug report' : 'Feature request',
        ]);
    }

    public function comment(Request $request, string $token): RedirectResponse
    {
        $report = $this->findReport($token);
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:10000'],
        ]);

        abort_unless($report->reference && $report->access_key, 409);

        // One key per comment being written, reused if the visitor resubmits after an error.
        $sessionKey = 'report-comment-key.'.substr(hash('sha256', $token), 0, 16);
        $idempotencyKey = $request->session()->get($sessionKey) ?? (string) Str::uuid();
        $request->session()->put($sessionKey, $idempotencyKey);

        try {
            $this->client->commentOnFeedback($report->reference, $report->access_key, [
                'message' => $validated['message'],
                'author_name' => $report->name,
            ], $idempotencyKey);
        } catch (DdManagementException $e) {
            if ($e->isValidation()) {
                throw ValidationException::withMessages(['message' => $e->fieldErrors()['message'] ?? ['This comment could not be sent.']]);
            }

            if (! $e->isRetryable()) {
                report($e);
            }

            return back()->withInput()->withErrors(['message' => 'Your comment could not be sent right now. Please try again in a few minutes.']);
        }

        $request->session()->forget($sessionKey);

        return redirect()->route('reports.show', $token)->with('toast', ['type' => 'success', 'message' => 'Your comment was added.']);
    }

    private function findReport(string $token): BugReport|FeatureRequest
    {
        abort_unless(preg_match('/^[A-Za-z0-9]{40}$/', $token) === 1, 404);

        return BugReport::findByStatusToken($token)
            ?? FeatureRequest::findByStatusToken($token)
            ?? abort(404);
    }
}
