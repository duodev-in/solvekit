<?php

namespace App\Services\Blog;

use App\Services\DdManagement\DdManagementClient;
use App\Services\DdManagement\DdManagementException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * The blog as the rest of the site sees it: whether it has posts (for the navbar, footer and home page),
 * the latest posts, and old URLs DD Management redirects. Every method is safe to call on any page:
 * without a token, or when DD Management is down, it answers "no blog" instead of failing the page.
 */
class Blog
{
    /**
     * How long a failed lookup is remembered, so an outage does not slow down every page.
     */
    private const FAILURE_CACHE_SECONDS = 60;

    public function __construct(private DdManagementClient $client) {}

    public function isEnabled(): bool
    {
        return $this->client->isConfigured();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function latest(int $count = 3): array
    {
        if (! $this->isEnabled()) {
            return [];
        }

        $failureKey = 'blog:latest-failed';

        if (Cache::has($failureKey)) {
            return [];
        }

        try {
            return array_slice($this->client->posts([], 1, max($count, 3))['data'] ?? [], 0, $count);
        } catch (Throwable $e) {
            Cache::put($failureKey, true, self::FAILURE_CACHE_SECONDS);

            if (! $e instanceof DdManagementException || ! $e->isRetryable()) {
                report($e);
            }

            return [];
        }
    }

    public function hasPosts(): bool
    {
        return $this->latest(1) !== [];
    }

    /**
     * A redirect for an old URL (from DD Management's redirects), or null.
     */
    public function redirectFor(Request $request): ?RedirectResponse
    {
        if (! $this->isEnabled() || ! $request->isMethod('GET') || Cache::has('blog:redirects-failed')) {
            return null;
        }

        try {
            $redirect = $this->client->redirects()['/'.trim($request->path(), '/')] ?? null;
        } catch (Throwable $e) {
            Cache::put('blog:redirects-failed', true, self::FAILURE_CACHE_SECONDS);

            return null;
        }

        if ($redirect === null) {
            return null;
        }

        $target = str_starts_with($redirect['to'], 'http') ? $redirect['to'] : url($redirect['to']);

        return redirect()->away($target, in_array($redirect['status_code'], [301, 302], true) ? $redirect['status_code'] : 301);
    }
}
