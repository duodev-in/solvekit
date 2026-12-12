<?php

namespace App\Http\Controllers;

use App\Models\BugReport;
use App\Models\FeatureRequest;
use App\Support\DdHelp;
use Illuminate\Http\RedirectResponse;

/**
 * Bug reports and feature requests moved to DD Help (G-07, DH-04): the old addresses answer with a
 * redirect there, so bookmarks and the private status links already sent to reporters keep working.
 */
class DdHelpRedirectController extends Controller
{
    public function bugReport(): RedirectResponse
    {
        return redirect()->away(DdHelp::feedback('bug'), 301);
    }

    public function featureRequest(): RedirectResponse
    {
        return redirect()->away(DdHelp::feedback('feature'), 301);
    }

    /**
     * A report's old private status page (/reports/{token}): its DD Help page, opened with the
     * stored access key; a report never filed in DD Management goes to SolveKit's help home.
     */
    public function report(string $token): RedirectResponse
    {
        abort_unless(preg_match('/^[A-Za-z0-9]{40}$/', $token) === 1, 404);

        $report = BugReport::findByStatusToken($token) ?? FeatureRequest::findByStatusToken($token) ?? abort(404);

        if ($report->reference && $report->access_key) {
            return redirect()->away(DdHelp::report($report->reference, $report->access_key));
        }

        return redirect()->away(DdHelp::home());
    }
}
