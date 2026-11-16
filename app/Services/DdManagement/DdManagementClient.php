<?php

namespace App\Services\DdManagement;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * DD Management API v1 client, server side only (docs: dd-management docs/api/AI_AGENT_GUIDE.md).
 * Used for the contact form, bug reports, feature requests and the blog.
 */
class DdManagementClient
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly string $token,
        private readonly int $timeout = 5,
        private readonly int $blogCacheSeconds = 300,
    ) {}

    public static function fromConfig(): self
    {
        $config = (array) config('services.dd_management', []);

        return new self(
            rtrim((string) ($config['url'] ?? ''), '/'),
            (string) ($config['token'] ?? ''),
            (int) ($config['timeout'] ?? 5),
            (int) ($config['blog_cache_seconds'] ?? 300),
        );
    }

    /**
     * Whether a token is set. Without one nothing is sent and the blog is hidden.
     */
    public function isConfigured(): bool
    {
        return $this->token !== '' && $this->baseUrl !== '';
    }

    /**
     * @param  array<string, mixed>  $fields  name, email, subject, message, website?, source_url?, client_ip?, client_user_agent?
     * @return array{id: string, classification: string, received_at: string}
     */
    public function submitContact(array $fields, string $idempotencyKey): array
    {
        return $this->send('post', '/contact-submissions', $this->withoutEmpty($fields), ['Idempotency-Key' => $idempotencyKey])['data'];
    }

    /**
     * File a bug report or feature request. For an anonymous visitor the answer carries `access_key`, once.
     *
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    public function createFeedback(array $fields, string $idempotencyKey): array
    {
        return $this->send('post', '/feedback', $this->withoutEmpty($fields), ['Idempotency-Key' => $idempotencyKey])['data'];
    }

    /**
     * An anonymous item with its public conversation, or null when it cannot be read.
     *
     * @return array<string, mixed>|null
     */
    public function feedbackItem(string $reference, string $accessKey): ?array
    {
        try {
            return $this->send('get', '/feedback/'.rawurlencode($reference), [], ['Feedback-Access-Key' => $accessKey])['data'];
        } catch (DdManagementException $e) {
            if ($e->errorCode === 'not_found') {
                return null;
            }

            throw $e;
        }
    }

    /**
     * A reporter comment on an anonymous item. It never changes the item's status.
     *
     * @param  array{message: string, author_name?: string|null}  $fields
     * @return array<string, mixed>
     */
    public function commentOnFeedback(string $reference, string $accessKey, array $fields, string $idempotencyKey): array
    {
        return $this->send('post', '/feedback/'.rawurlencode($reference).'/comments', $this->withoutEmpty($fields), [
            'Idempotency-Key' => $idempotencyKey,
            'Feedback-Access-Key' => $accessKey,
        ])['data'];
    }

    /**
     * @param  array{category?: string|null, tag?: string|null, q?: string|null}  $filters
     * @return array{data: list<array<string, mixed>>, meta: array<string, int|null>, links: array<string, string|null>}
     */
    public function posts(array $filters = [], int $page = 1, int $perPage = 12): array
    {
        $query = $this->withoutEmpty([
            'category' => $filters['category'] ?? null,
            'tag' => $filters['tag'] ?? null,
            'q' => $filters['q'] ?? null,
            'page' => max(1, $page),
            'per_page' => min(50, max(1, $perPage)),
        ]);

        // Searches are not cached: too many distinct keys.
        if (isset($query['q'])) {
            return $this->send('get', '/posts', $query);
        }

        return $this->cached('posts:'.md5(serialize($query)), fn () => $this->send('get', '/posts', $query));
    }

    /**
     * The post, or null when it does not exist or is not published.
     *
     * @return array<string, mixed>|null
     */
    public function post(string $slug): ?array
    {
        return $this->cached('post:'.$slug, function () use ($slug) {
            try {
                return $this->send('get', '/posts/'.rawurlencode($slug))['data'];
            } catch (DdManagementException $e) {
                if ($e->errorCode === 'not_found') {
                    return null;
                }

                throw $e;
            }
        });
    }

    /**
     * @return list<array{slug: string, name: string, post_count: int}>
     */
    public function categories(): array
    {
        return $this->cached('categories', fn () => $this->send('get', '/categories')['data']);
    }

    /**
     * @return list<array{slug: string, name: string, post_count: int}>
     */
    public function tags(): array
    {
        return $this->cached('tags', fn () => $this->send('get', '/tags')['data']);
    }

    /**
     * Old URLs, keyed by path: ['/old-path' => ['to' => '/blog/new', 'status_code' => 301]].
     *
     * @return array<string, array{to: string, status_code: int}>
     */
    public function redirects(): array
    {
        return $this->cached('redirects', fn () => collect($this->send('get', '/redirects')['data'])
            ->mapWithKeys(fn (array $redirect) => ['/'.trim((string) $redirect['from'], '/') => [
                'to' => (string) $redirect['to'],
                'status_code' => (int) $redirect['status_code'],
            ]])
            ->all());
    }

    /**
     * The blog sitemap or RSS feed as DD Management renders it.
     *
     * @return array{body: string, content_type: string}
     */
    public function postsXml(string $kind): array
    {
        $path = $kind === 'feed' ? '/posts/feed.xml' : '/posts/sitemap.xml';

        return $this->cached('xml:'.$kind, function () use ($path) {
            try {
                $response = $this->request()->accept('application/xml, application/rss+xml, */*')->get($path);
            } catch (ConnectionException $e) {
                throw new DdManagementException('connection_failed', 'DD Management is not reachable: '.$e->getMessage(), 0);
            }

            if (! $response->successful()) {
                throw $this->toException($response);
            }

            return ['body' => $response->body(), 'content_type' => $response->header('Content-Type') ?: 'application/xml'];
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $headers
     * @return array<string, mixed>
     */
    private function send(string $method, string $path, array $payload = [], array $headers = []): array
    {
        if (! $this->isConfigured()) {
            throw new DdManagementException('not_configured', 'DD Management is not configured.', 0);
        }

        try {
            $response = $this->request()->withHeaders($headers)->{$method}($path, $payload);
        } catch (ConnectionException $e) {
            throw new DdManagementException('connection_failed', 'DD Management is not reachable: '.$e->getMessage(), 0);
        }

        if ($response->successful()) {
            return (array) $response->json();
        }

        throw $this->toException($response);
    }

    private function request(): PendingRequest
    {
        return Http::baseUrl($this->baseUrl)
            ->withToken($this->token)
            ->acceptJson()
            ->asJson()
            ->connectTimeout(3)
            ->timeout($this->timeout)
            // Retry connection errors, 409 (idempotency in progress), 429 and 5xx; never auth or validation errors.
            ->retry(3, function (int $attempt, Throwable $exception) {
                $retryAfter = $exception instanceof RequestException ? (int) $exception->response->header('Retry-After') : 0;

                return $retryAfter > 0 ? min($retryAfter, 10) * 1000 : 200 * $attempt;
            }, function (Throwable $exception) {
                if ($exception instanceof ConnectionException) {
                    return true;
                }

                $status = $exception instanceof RequestException ? $exception->response->status() : 0;

                return $status === 409 || $status === 429 || $status >= 500;
            }, throw: false);
    }

    private function toException(Response $response): DdManagementException
    {
        $error = (array) ($response->json('error') ?? []);

        return new DdManagementException(
            (string) ($error['code'] ?? 'http_'.$response->status()),
            (string) ($error['message'] ?? 'Unexpected response from DD Management.'),
            $response->status(),
            (array) ($error['details'] ?? []),
            $response->header('Retry-After') !== '' ? (int) $response->header('Retry-After') : null,
        );
    }

    /**
     * Cached by token prefix, so a rotated token never reads another token's cache.
     */
    private function cached(string $key, Closure $callback): mixed
    {
        if ($this->blogCacheSeconds <= 0) {
            return $callback();
        }

        return Cache::remember('dd-management:'.substr($this->token, 0, 12).':'.$key, $this->blogCacheSeconds, $callback);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function withoutEmpty(array $values): array
    {
        return array_filter($values, fn ($value) => $value !== null && $value !== '' && $value !== []);
    }

    /**
     * A new Idempotency-Key.
     */
    public static function newKey(): string
    {
        return (string) Str::uuid();
    }
}
