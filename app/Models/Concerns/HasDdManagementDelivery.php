<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Outbox state of a submission: pending → sent, or failed after a permanent error or the last retry.
 * Rows created before DD Management was used are "local_only" and are never sent.
 *
 * @property string $delivery_status
 */
trait HasDdManagementDelivery
{
    public const DELIVERY_PENDING = 'pending';

    public const DELIVERY_SENT = 'sent';

    public const DELIVERY_FAILED = 'failed';

    public const DELIVERY_LOCAL_ONLY = 'local_only';

    public static function bootHasDdManagementDelivery(): void
    {
        static::creating(function (self $model): void {
            $model->idempotency_key ??= (string) Str::uuid();
            $model->delivery_status ??= self::DELIVERY_PENDING;
        });
    }

    public function initializeHasDdManagementDelivery(): void
    {
        // Visitor details and keys never leave the model through toArray()/JSON.
        $this->mergeHidden(['idempotency_key', 'client_ip', 'client_user_agent', 'honeypot', 'access_key', 'status_token_hash']);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopePendingDelivery(Builder $query): Builder
    {
        return $query->where('delivery_status', self::DELIVERY_PENDING);
    }

    public function isPendingDelivery(): bool
    {
        return $this->delivery_status === self::DELIVERY_PENDING;
    }

    /**
     * Sent: the visitor's IP address and user agent were only needed for DD Management's spam check.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function markDelivered(string $remoteId, array $attributes = []): void
    {
        $this->forceFill($attributes + [
            'ddm_id' => $remoteId,
            'delivery_status' => self::DELIVERY_SENT,
            'delivery_error' => null,
            'delivered_at' => now(),
            'client_ip' => null,
            'client_user_agent' => null,
        ])->save();
    }

    public function markDeliveryFailed(string $errorCode): void
    {
        $this->forceFill([
            'delivery_status' => self::DELIVERY_FAILED,
            'delivery_error' => Str::limit($errorCode, 100, ''),
        ])->save();
    }

    public function noteDeliveryError(string $errorCode): void
    {
        $this->forceFill(['delivery_error' => Str::limit($errorCode, 100, '')])->save();
    }
}
