<?php

namespace App\Models;

use App\Models\Concerns\HasDdManagementDelivery;
use App\Models\Concerns\HasReportStatusPage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A feature request sent from SolveKit's own form, filed in DD Management as an anonymous feedback item of type
 * "feature". New ones are filed on DD Help (G-07); these rows stay as history and for the old
 * /reports/{token} links, which now redirect to DD Help.
 */
class FeatureRequest extends Model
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
}
