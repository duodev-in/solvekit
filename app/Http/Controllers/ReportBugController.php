<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBugReportRequest;
use App\Models\BugReport;
use App\Services\Submissions\SubmissionOutbox;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportBugController extends Controller
{
    public function __construct(private SubmissionOutbox $outbox) {}

    /**
     * A calculator's "Report a problem" link passes its own path as ?page=, to fill in the page address.
     */
    public function create(Request $request): View
    {
        $page = (string) $request->query('page', '');

        return view('report-bug.create', [
            'pageUrl' => preg_match('#^/[A-Za-z0-9/_\-.]{0,250}$#', $page) === 1 ? url($page) : null,
        ]);
    }

    public function store(StoreBugReportRequest $request): RedirectResponse
    {
        $report = new BugReport($request->safe()->except('website') + $this->outbox->visitorContext($request) + ['user_id' => $request->user()?->id]);
        $token = $report->issueStatusToken();
        $report->save();

        $this->outbox->queue($report);

        return redirect()->route('reports.show', $token)->with('reportCreated', true);
    }
}
