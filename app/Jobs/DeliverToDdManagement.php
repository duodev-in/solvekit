<?php

namespace App\Jobs;

use App\Contracts\DeliversToDdManagement;
use App\Services\DdManagement\DdManagementClient;
use App\Services\DdManagement\DdManagementException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Sends one outbox row (contact message, bug report, feature request) to DD Management.
 * Retries connection errors, 429 and 5xx with backoff, always with the row's own Idempotency-Key,
 * so a retry never creates a second item. Permanent errors mark the row as failed.
 * Without an API token the row simply stays pending for `submissions:deliver` to pick up later.
 */
class DeliverToDdManagement implements ShouldQueue
{
    use Queueable;

    public int $tries = 6;

    public int $timeout = 60;

    public function __construct(public Model&DeliversToDdManagement $submission) {}

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [30, 120, 600, 1800, 3600];
    }

    public function handle(DdManagementClient $client): void
    {
        $submission = $this->submission->fresh();

        if ($submission === null || ! $submission->isPendingDelivery() || ! $client->isConfigured()) {
            return;
        }

        $submission->increment('delivery_attempts');

        try {
            $submission->sendTo($client);
        } catch (DdManagementException $e) {
            if ($e->isRetryable()) {
                $submission->noteDeliveryError($e->errorCode);

                throw $e;
            }

            // 401/403/422 and other permanent answers: retrying would give the same result.
            $submission->markDeliveryFailed($e->errorCode);
            report($e);
        }
    }

    public function failed(?Throwable $exception): void
    {
        $submission = $this->submission->fresh();

        if ($submission?->isPendingDelivery()) {
            $submission->markDeliveryFailed($exception instanceof DdManagementException ? $exception->errorCode : 'job_failed');
        }
    }
}
