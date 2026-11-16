<?php

namespace App\Contracts;

use App\Services\DdManagement\DdManagementClient;

/**
 * A submission saved locally first and then sent to DD Management by App\Jobs\DeliverToDdManagement.
 */
interface DeliversToDdManagement
{
    /**
     * Send the submission. Throws App\Services\DdManagement\DdManagementException on failure;
     * it must be safe to call again with the same Idempotency-Key.
     */
    public function sendTo(DdManagementClient $client): void;
}
