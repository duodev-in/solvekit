<?php

namespace Tests\Feature;

use App\Models\SiteRating;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteRatingTest extends TestCase
{
    use RefreshDatabase;

    public function test_calculator_pages_carry_the_hidden_rating_prompt(): void
    {
        $route = collect(config('math.calculators'))->pluck('route_name')->first();

        $this->get(route($route))
            ->assertOk()
            ->assertSee('data-site-rating', false)
            ->assertSee('data-store-url="'.route('ratings.store', [], false).'"', false);

        $this->get(route('home'))->assertDontSee('data-site-rating', false);
    }

    public function test_a_rating_is_stored_without_visitor_details_and_returns_a_comment_token(): void
    {
        $response = $this->postJson(route('ratings.store'), ['rating' => 4, 'tool_path' => '/math/percentages/percentage-calculator', 'calculators_used' => 3])
            ->assertCreated()
            ->assertJson(['status' => 'ok']);

        $rating = SiteRating::sole();
        $this->assertSame(4, $rating->rating);
        $this->assertSame('/math/percentages/percentage-calculator', $rating->tool_path);
        $this->assertSame(3, $rating->calculators_used);
        $this->assertSame(hash('sha256', $response->json('token')), $rating->edit_token_hash);
        $this->assertArrayNotHasKey('ip_address', $rating->getAttributes());
    }

    public function test_ratings_are_validated(): void
    {
        $this->postJson(route('ratings.store'), ['rating' => 6])->assertJsonValidationErrors('rating');
        $this->postJson(route('ratings.store'), ['rating' => 0])->assertJsonValidationErrors('rating');
        $this->postJson(route('ratings.store'), ['rating' => 3, 'tool_path' => 'https://evil.example'])->assertJsonValidationErrors('tool_path');
        $this->assertSame(0, SiteRating::count());
    }

    public function test_a_filled_honeypot_is_answered_but_not_stored(): void
    {
        $this->postJson(route('ratings.store'), ['rating' => 5, 'website' => 'spam'])->assertCreated();

        $this->assertSame(0, SiteRating::count());
    }

    public function test_a_comment_needs_the_token_and_can_be_added_once(): void
    {
        $token = $this->postJson(route('ratings.store'), ['rating' => 2])->json('token');
        $rating = SiteRating::sole();

        $this->postJson(route('ratings.comment', $rating), ['token' => str_repeat('x', 40), 'comment' => 'Hi'])->assertNotFound();
        $this->postJson(route('ratings.comment', $rating), ['token' => $token, 'comment' => '  The unit menu is hard to find.  '])->assertOk();
        $this->postJson(route('ratings.comment', $rating), ['token' => $token, 'comment' => 'Second try'])->assertNotFound();

        $this->assertSame('The unit menu is hard to find.', $rating->fresh()->comment);
    }

    public function test_the_admin_ratings_page_shows_the_average_and_needs_the_permission(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        SiteRating::insert([
            ['rating' => 5, 'comment' => 'Great', 'tool_path' => '/math/a', 'calculators_used' => 3, 'edit_token_hash' => str_repeat('a', 64), 'created_at' => now(), 'updated_at' => now()],
            ['rating' => 2, 'comment' => null, 'tool_path' => '/math/b', 'calculators_used' => 4, 'edit_token_hash' => str_repeat('b', 64), 'created_at' => now(), 'updated_at' => now()],
        ]);

        $developer = User::factory()->create(['status' => 'active']);
        $developer->assignRole('developer');

        $this->actingAs($developer)->get(route('admin.site-ratings.index'))
            ->assertOk()
            ->assertSeeText('3.50')
            ->assertSeeText('Great');

        $this->actingAs($developer)->get(route('admin.site-ratings.index', ['stars' => 5]))->assertSeeText('Great');
        $this->actingAs($developer)->get(route('admin.site-ratings.index', ['stars' => 2]))->assertDontSeeText('Great');

        $this->get(route('admin.dashboard'))->assertOk()->assertSeeText('Sent to DD Management');
    }
}
