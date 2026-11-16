<?php

namespace App\Http\Controllers;

use App\Services\Blog\Blog;
use App\Services\DdManagement\DdManagementClient;
use App\Services\DdManagement\DdManagementException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * The blog, read from DD Management (posts, categories, tags, sitemap, feed). 404 while no API token is set.
 */
class BlogController extends Controller
{
    private const PER_PAGE = 12;

    public function __construct(private DdManagementClient $client, private Blog $blog) {}

    public function index(Request $request): View
    {
        abort_unless($this->blog->isEnabled(), 404);

        $filters = [
            'category' => $this->slug($request->query('category')),
            'tag' => $this->slug($request->query('tag')),
            'q' => mb_substr(trim((string) $request->query('q', '')), 0, 100) ?: null,
        ];
        $page = max(1, (int) $request->query('page', 1));

        try {
            $result = $this->client->posts($filters, $page, self::PER_PAGE);
            $categories = $this->client->categories();
        } catch (DdManagementException $e) {
            if ($e->isValidation()) {
                abort(404);
            }

            report($e);

            return view('blog.index', ['posts' => [], 'meta' => [], 'categories' => [], 'filters' => $filters, 'unavailable' => true]);
        }

        abort_if($page > 1 && $result['data'] === [], 404);

        return view('blog.index', [
            'posts' => $result['data'],
            'meta' => $result['meta'] ?? [],
            'categories' => $categories,
            'filters' => $filters,
            'unavailable' => false,
        ]);
    }

    public function show(string $slug): View
    {
        abort_unless($this->blog->isEnabled(), 404);

        try {
            $post = $this->client->post($slug);
        } catch (DdManagementException $e) {
            report($e);
            abort(503);
        }

        abort_if($post === null, 404);

        $related = collect($this->blog->latest(4))->reject(fn (array $other) => ($other['slug'] ?? null) === $slug)->take(3)->values()->all();

        return view('blog.show', ['post' => $post, 'related' => $related]);
    }

    public function sitemap(): Response
    {
        return $this->xml('sitemap');
    }

    public function feed(): Response
    {
        return $this->xml('feed');
    }

    private function xml(string $kind): Response
    {
        abort_unless($this->blog->isEnabled(), 404);

        try {
            $xml = $this->client->postsXml($kind);
        } catch (DdManagementException $e) {
            report($e);
            abort($e->status === 409 ? 404 : 503);
        }

        return response($xml['body'], 200, ['Content-Type' => $xml['content_type']]);
    }

    private function slug(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^[a-z0-9-]{1,100}$/', $value) === 1 ? $value : null;
    }
}
