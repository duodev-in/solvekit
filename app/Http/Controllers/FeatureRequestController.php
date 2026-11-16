<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFeatureRequestRequest;
use App\Models\FeatureRequest;
use App\Services\Submissions\SubmissionOutbox;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FeatureRequestController extends Controller
{
    public function __construct(private SubmissionOutbox $outbox) {}

    public function create(): View
    {
        return view('feature-requests.create');
    }

    public function store(StoreFeatureRequestRequest $request): RedirectResponse
    {
        $featureRequest = new FeatureRequest($request->safe()->except('website') + $this->outbox->visitorContext($request) + ['user_id' => $request->user()?->id]);
        $token = $featureRequest->issueStatusToken();
        $featureRequest->save();

        $this->outbox->queue($featureRequest);

        return redirect()->route('reports.show', $token)->with('reportCreated', true);
    }
}
