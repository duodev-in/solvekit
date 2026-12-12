<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * A bug report or feature request the visitor followed on a private status page (/reports/{token}); since G-07
 * that address redirects to the report on DD Help.
 * Only a hash of the page token is stored; DD Management's access key is stored encrypted.
 */
trait HasReportStatusPage
{
    /**
     * A new status page token: set on the model (as a hash) and returned once, for the visitor's link.
     */
    public function issueStatusToken(): string
    {
        $token = Str::random(40);
        $this->status_token_hash = self::hashStatusToken($token);

        return $token;
    }

    public static function hashStatusToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function findByStatusToken(string $token): ?static
    {
        return static::query()->where('status_token_hash', self::hashStatusToken($token))->first();
    }

    /**
     * "bug" or "feature", as DD Management names the type.
     */
    abstract public function feedbackType(): string;

    abstract public function displayTitle(): string;
}
