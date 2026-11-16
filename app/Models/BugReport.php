<?php

namespace App\Models;

use App\Contracts\DeliversToDdManagement;
use App\Models\Concerns\HasDdManagementDelivery;
use App\Models\Concerns\HasReportStatusPage;
use App\Services\DdManagement\DdManagementClient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A bug report: saved here, then filed in DD Management as an anonymous feedback item of type "bug".
 */
class BugReport extends Model implements DeliversToDdManagement
{
    use HasDdManagementDelivery, HasReportStatusPage;

    public const SEVERITIES = ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'critical' => 'Critical'];

    protected $fillable = [
        'user_id',
        'name',
        'email',
        'subject',
        'description',
        'steps',
        'expected_result',
        'actual_result',
        'severity',
        'page_url',
        'source_url',
        'client_ip',
        'client_user_agent',
        'honeypot',
    ];

    protected function casts(): array
    {
        return [
            'access_key' => 'encrypted',
            'delivered_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function feedbackType(): string
    {
        return 'bug';
    }

    public function displayTitle(): string
    {
        return (string) $this->subject;
    }

    public function sendTo(DdManagementClient $client): void
    {
        $item = $client->createFeedback([
            'type' => 'bug',
            'title' => $this->subject,
            'description' => $this->description,
            'steps' => $this->steps,
            'expected_result' => $this->expected_result,
            'actual_result' => $this->actual_result,
            'severity' => $this->severity,
            'environment' => array_filter([
                'app_version' => config('app.version'),
                'page_url' => $this->page_url,
                'browser' => $this->client_user_agent ? mb_substr($this->client_user_agent, 0, 200) : null,
            ]),
            'requester_name' => $this->name,
            'requester_email' => $this->email,
            'website' => $this->honeypot,
            'source_url' => $this->source_url,
            'client_ip' => $this->client_ip,
            'client_user_agent' => $this->client_user_agent,
        ], (string) $this->idempotency_key);

        $this->markDelivered((string) $item['id'], [
            'reference' => $item['reference'] ?? null,
            'access_key' => $item['access_key'] ?? null,
        ]);
    }
}
