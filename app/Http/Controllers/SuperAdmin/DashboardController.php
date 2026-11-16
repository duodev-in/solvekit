<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BugReport;
use App\Models\ContactMessage;
use App\Models\FeatureRequest;
use App\Models\SiteRating;
use App\Models\User;
use App\Services\DdManagement\DdManagementClient;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(DdManagementClient $client): View
    {
        $outbox = collect([
            'Contact messages' => ContactMessage::class,
            'Bug reports' => BugReport::class,
            'Feature requests' => FeatureRequest::class,
        ])->map(fn (string $model) => [
            'pending' => $model::query()->where('delivery_status', $model::DELIVERY_PENDING)->count(),
            'failed' => $model::query()->where('delivery_status', $model::DELIVERY_FAILED)->count(),
            'sent' => $model::query()->where('delivery_status', $model::DELIVERY_SENT)->count(),
        ]);

        return view('superadmin.dashboard', [
            'userCount' => User::count(),
            'activeUserCount' => User::where('status', 'active')->count(),
            'ratingCount' => SiteRating::count(),
            'ratingAverage' => SiteRating::count() > 0 ? round((float) SiteRating::avg('rating'), 2) : null,
            'outbox' => $outbox,
            'ddManagementConfigured' => $client->isConfigured(),
            'recentAuditLogs' => AuditLog::with('user')->latest()->take(6)->get(),
        ]);
    }
}
