<?php

namespace App\Models;

use App\Contracts\DeliversToDdManagement;
use App\Models\Concerns\HasDdManagementDelivery;
use App\Services\DdManagement\DdManagementClient;
use Illuminate\Database\Eloquent\Model;

/**
 * A contact form message: saved here, then delivered to DD Management (contact submissions).
 */
class ContactMessage extends Model implements DeliversToDdManagement
{
    use HasDdManagementDelivery;

    protected $fillable = [
        'name',
        'email',
        'subject',
        'message',
        'source_url',
        'client_ip',
        'client_user_agent',
        'honeypot',
    ];

    protected function casts(): array
    {
        return [
            'delivered_at' => 'datetime',
        ];
    }

    public function sendTo(DdManagementClient $client): void
    {
        $submission = $client->submitContact([
            'name' => $this->name,
            'email' => $this->email,
            'subject' => $this->subject,
            'message' => $this->message,
            'website' => $this->honeypot,
            'source_url' => $this->source_url,
            'client_ip' => $this->client_ip,
            'client_user_agent' => $this->client_user_agent,
        ], (string) $this->idempotency_key);

        $this->markDelivered((string) $submission['id']);
    }
}
