<?php

namespace App\Models;

use App\Contracts\DeliversToDdManagement;
use App\Models\Concerns\HasDdManagementDelivery;
use App\Models\Concerns\HasReportStatusPage;
use App\Services\DdManagement\DdManagementClient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A feature request: saved here, then filed in DD Management as an anonymous feedback item of type "feature".
 */
class FeatureRequest extends Model implements DeliversToDdManagement
{
    use HasDdManagementDelivery, HasReportStatusPage;

    public const IMPORTANCE = ['low' => 'Nice to have', 'medium' => 'Would help me often', 'high' => 'I need it'];

    protected $fillable = [
        'user_id',
        'name',
        'email',
        'title',
        'description',
        'use_case',
        'importance',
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
        return 'feature';
    }

    public function displayTitle(): string
    {
        return (string) $this->title;
    }

    public function sendTo(DdManagementClient $client): void
    {
        $item = $client->createFeedback([
            'type' => 'feature',
            'title' => $this->title,
            'description' => $this->description,
            'use_case' => $this->use_case,
            'importance' => $this->importance,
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
