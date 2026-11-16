<?php

namespace Tests\Feature;

use App\Services\DdManagement\DdManagementClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BlogTest extends TestCase
{
    private function configureApi(): void
    {
        config(['services.dd_management.token' => 'svc_test', 'services.dd_management.url' => 'https://ddm.test/api/v1']);
        app()->forgetInstance(DdManagementClient::class);
    }

    /**
     * @return array<string, mixed>
     */
    private function postData(array $overrides = []): array
    {
        return $overrides + [
            'id' => 'p1', 'slug' => 'how-compound-interest-works', 'title' => 'How compound interest <works>', 'excerpt' => 'Interest on interest, explained.',
            'reading_time_minutes' => 4, 'published_at' => '2026-11-10T09:00:00Z', 'updated_at' => '2026-11-12T09:00:00Z',
            'author' => ['name' => 'Asha', 'slug' => 'asha'], 'category' => ['slug' => 'finance', 'name' => 'Finance'], 'tags' => [['slug' => 'interest', 'name' => 'interest']],
            'featured_image' => null,
            'seo' => ['title' => 'Compound interest explained', 'description' => 'Interest on interest.', 'canonical_url' => null, 'og_image_url' => null, 'og_image' => null, 'noindex' => false],
        ];
    }

    private function fakeBlog(?array $posts = null): void
    {
        $posts ??= [$this->postData()];

        Http::fake([
            'ddm.test/api/v1/posts/how-compound-interest-works' => Http::response(['data' => $this->postData(['content' => '<h2>Why it grows</h2><p>Each period adds interest.</p>'])]),
            'ddm.test/api/v1/posts/missing' => Http::response(['error' => ['code' => 'not_found', 'message' => 'x']], 404),
            'ddm.test/api/v1/posts/sitemap.xml' => Http::response('<?xml version="1.0"?><urlset/>', 200, ['Content-Type' => 'application/xml; charset=utf-8']),
            'ddm.test/api/v1/posts/feed.xml' => Http::response('<?xml version="1.0"?><rss/>', 200, ['Content-Type' => 'application/rss+xml; charset=utf-8']),
            'ddm.test/api/v1/posts*' => Http::response(['data' => $posts, 'meta' => ['current_page' => 1, 'per_page' => 12, 'total' => count($posts), 'last_page' => 1], 'links' => []]),
            'ddm.test/api/v1/categories' => Http::response(['data' => [['slug' => 'finance', 'name' => 'Finance', 'post_count' => 1]], 'meta' => ['total' => 1]]),
            'ddm.test/api/v1/redirects' => Http::response(['data' => [['from' => '/old-interest-post', 'to' => '/blog/how-compound-interest-works', 'status_code' => 301, 'type' => 'post']], 'meta' => ['total' => 1]]),
        ]);
    }

    public function test_the_blog_is_hidden_without_a_token(): void
    {
        Http::fake();

        $this->get(route('blog.index'))->assertNotFound();
        $this->get(route('blog.show', 'anything'))->assertNotFound();
        $this->get(route('home'))->assertOk()->assertDontSee(route('blog.index'), false);
        Http::assertNothingSent();
    }

    public function test_the_blog_lists_posts_and_links_appear_across_the_site(): void
    {
        $this->configureApi();
        $this->fakeBlog();

        $this->get(route('blog.index'))
            ->assertOk()
            ->assertSee('href="'.route('blog.show', 'how-compound-interest-works').'"', false)
            ->assertSee('How compound interest &lt;works&gt;', false)
            ->assertSeeText('Finance')
            ->assertSee('application/rss+xml', false);

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('From the blog')
            ->assertSee('href="'.route('blog.index').'"', false);

        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer svc_test'));
    }

    public function test_a_post_renders_its_html_content_and_seo_tags(): void
    {
        $this->configureApi();
        config(['services.adsense.preview' => true]);
        $this->fakeBlog();

        $this->get(route('blog.show', 'how-compound-interest-works'))
            ->assertOk()
            ->assertSee('<h2>Why it grows</h2>', false)
            ->assertSee('<title>Compound interest explained | SolveKit Blog</title>', false)
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertSee('"@type":"BlogPosting"', false)
            ->assertSee('data-ad-placement="blog-post-after-content"', false);
    }

    public function test_noindex_posts_carry_a_robots_tag(): void
    {
        $this->configureApi();
        $post = $this->postData(['content' => '<p>x</p>']);
        $post['seo']['noindex'] = true;
        Http::fake(['ddm.test/api/v1/posts/how-compound-interest-works' => Http::response(['data' => $post]), '*' => Http::response(['data' => [], 'meta' => []])]);

        $this->get(route('blog.show', 'how-compound-interest-works'))->assertSee('<meta name="robots" content="noindex, follow">', false);
    }

    public function test_a_missing_post_is_a_404(): void
    {
        $this->configureApi();
        $this->fakeBlog();

        $this->get(route('blog.show', 'missing'))->assertNotFound();
    }

    public function test_sitemap_and_feed_are_proxied_with_their_content_type(): void
    {
        $this->configureApi();
        $this->fakeBlog();

        $this->get(route('blog.sitemap'))->assertOk()->assertHeader('Content-Type', 'application/xml; charset=utf-8');
        $this->get(route('blog.feed'))->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=utf-8');
    }

    public function test_old_urls_are_redirected_before_the_404_page(): void
    {
        $this->configureApi();
        $this->fakeBlog();

        $this->get('/old-interest-post/')->assertRedirect(url('/blog/how-compound-interest-works'))->assertStatus(301);
        $this->get('/never-existed')->assertNotFound();
    }

    public function test_pages_still_load_when_dd_management_is_down(): void
    {
        $this->configureApi();
        Http::fake(['*' => Http::response(['error' => ['code' => 'service_unavailable', 'message' => 'x']], 503)]);

        $this->get(route('home'))->assertOk()->assertDontSeeText('From the blog');
        $this->get(route('blog.index'))->assertOk()->assertSeeText('could not be loaded right now');
        $this->get('/no-such-page')->assertNotFound();
    }
}
