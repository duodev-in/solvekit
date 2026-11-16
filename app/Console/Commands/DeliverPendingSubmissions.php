<?php

namespace App\Console\Commands;

use App\Jobs\DeliverToDdManagement;
use App\Models\BugReport;
use App\Models\ContactMessage;
use App\Models\FeatureRequest;
use App\Services\DdManagement\DdManagementClient;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;

/**
 * Queues outbox rows that are still waiting: those saved while no API token was set, and any whose
 * job was lost. With --failed it also retries rows that failed (after fixing the cause).
 * Scheduled every ten minutes in routes/console.php.
 */
class DeliverPendingSubmissions extends Command
{
    protected $signature = 'submissions:deliver
        {--failed : Also retry submissions that failed}
        {--older-than=10 : Only rows created at least this many minutes ago (0 for all)}';

    protected $description = 'Send waiting contact messages, bug reports and feature requests to DD Management';

    public function handle(DdManagementClient $client): int
    {
        if (! $client->isConfigured()) {
            $this->warn('DD_MANAGEMENT_API_TOKEN is not set: nothing was sent.');

            return self::SUCCESS;
        }

        $statuses = $this->option('failed') ? [ContactMessage::DELIVERY_PENDING, ContactMessage::DELIVERY_FAILED] : [ContactMessage::DELIVERY_PENDING];
        $cutoff = now()->subMinutes(max(0, (int) $this->option('older-than')));
        $queued = 0;

        foreach ([ContactMessage::class, BugReport::class, FeatureRequest::class] as $modelClass) {
            $modelClass::query()
                ->whereIn('delivery_status', $statuses)
                ->where('created_at', '<=', $cutoff)
                ->orderBy('id')
                ->each(function (Model $submission) use (&$queued) {
                    if ($submission->delivery_status !== ContactMessage::DELIVERY_PENDING) {
                        $submission->forceFill(['delivery_status' => ContactMessage::DELIVERY_PENDING])->save();
                    }

                    DeliverToDdManagement::dispatch($submission);
                    $queued++;
                });
        }

        $this->info("Queued {$queued} submission(s).");

        return self::SUCCESS;
    }
}
