<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Fact;
use App\Models\PublishedSite;
use App\Models\SiteDraft;
use App\Models\User;
use App\Services\PublishingService;
use App\Services\WebsiteGeneratorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublishAuthorizationAndSnapshotTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_publish(): void
    {
        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Sunset Grill',
            'city' => 'Miami',
        ]);

        $this->post(route('publish', $business))
            ->assertRedirect(route('login'));
    }

    public function test_user_cannot_publish_another_users_business(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();

        $business = Business::create([
            'user_id' => $owner->id,
            'name' => 'Sunset Grill',
            'city' => 'Miami',
        ]);

        $this->actingAs($attacker)
            ->post(route('publish', $business))
            ->assertForbidden();
    }

    public function test_publishing_creates_snapshot_and_later_draft_edits_do_not_mutate_snapshot(): void
    {
        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Original Pasta House',
            'city' => 'Boston',
        ]);

        Fact::create([
            'business_id' => $business->id,
            'field_name' => 'phone',
            'fact_value' => '(617) 555-1234',
            'status' => Fact::STATUS_CONFIRMED,
        ]);

        $generator = app(WebsiteGeneratorService::class);
        $draft = $generator->generateFullDraft($business);

        // Assert initial draft headline
        $this->assertEquals('Original Pasta House', $draft->sections['hero']['headline']);

        // Publish
        $this->actingAs($user)
            ->post(route('publish', $business))
            ->assertRedirect(route('businesses.show', $business));

        // Public site is accessible without authentication
        $response = $this->get('/sites/' . $business->slug);
        $response->assertStatus(200);
        $response->assertSee('Original Pasta House');

        // Now edit draft in editor to something completely different
        $modifiedSections = $draft->sections;
        $modifiedSections['hero']['headline'] = 'MODIFIED UNPUBLISHED HEADLINE';
        $draft->sections = $modifiedSections;
        $draft->save();

        // Check public site again: it MUST STILL show the published snapshot, NOT the draft edit!
        $publicCheck = $this->get('/sites/' . $business->slug);
        $publicCheck->assertStatus(200);
        $publicCheck->assertSee('Original Pasta House');
        $publicCheck->assertDontSee('MODIFIED UNPUBLISHED HEADLINE');

        // Republish and confirm change is now live
        $this->actingAs($user)
            ->post(route('publish', $business));

        $republishedCheck = $this->get('/sites/' . $business->slug);
        $republishedCheck->assertStatus(200);
        $republishedCheck->assertSee('MODIFIED UNPUBLISHED HEADLINE');
    }

    public function test_owner_can_unpublish_site_and_unauthorized_user_is_forbidden(): void
    {
        $user = User::factory()->create();
        $attacker = User::factory()->create();

        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Coastal Seafood',
            'city' => 'Seattle',
        ]);

        $generator = app(WebsiteGeneratorService::class);
        $generator->generateFullDraft($business);

        // Publish site
        $this->actingAs($user)->post(route('publish', $business));
        $this->assertEquals('published', $business->fresh()->status);
        $this->assertDatabaseHas('published_sites', ['business_id' => $business->id]);

        $this->get('/sites/' . $business->slug)->assertStatus(200);

        // Attacker cannot unpublish
        $this->actingAs($attacker)->post(route('unpublish', $business))->assertForbidden();

        // Owner can unpublish
        $this->actingAs($user)->post(route('unpublish', $business))
            ->assertSessionHas('info');

        // Business status is back to draft
        $this->assertEquals('draft', $business->fresh()->status);
        $this->assertDatabaseMissing('published_sites', ['business_id' => $business->id]);

        // Accessing public URL now returns 404 with unpublished notice
        $response = $this->get('/sites/' . $business->slug);
        $response->assertStatus(404);
        $response->assertSee('This business website is currently in draft preparation');
    }

    public function test_owner_can_update_slug_and_unauthorized_user_is_forbidden(): void
    {
        $user = User::factory()->create();
        $attacker = User::factory()->create();

        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Pizzaria Bella',
            'city' => 'Rome',
            'slug' => 'pizzaria-bella-rome',
        ]);

        $generator = app(WebsiteGeneratorService::class);
        $generator->generateFullDraft($business);

        // Publish site
        $this->actingAs($user)->post(route('publish', $business));
        $this->get('/sites/pizzaria-bella-rome')->assertStatus(200);

        // Attacker cannot change slug
        $this->actingAs($attacker)->post(route('businesses.updateSlug', $business), ['slug' => 'hacked-slug'])
            ->assertForbidden();

        // Owner updates slug
        $response = $this->actingAs($user)->post(route('businesses.updateSlug', $business), [
            'slug' => 'pizzaria-bella-official',
        ]);
        $response->assertSessionHas('success');

        $this->assertEquals('pizzaria-bella-official', $business->fresh()->slug);
        $this->assertDatabaseHas('published_sites', [
            'business_id' => $business->id,
            'slug' => 'pizzaria-bella-official',
        ]);

        // Old URL returns 404
        $this->get('/sites/pizzaria-bella-rome')->assertStatus(404);

        // New URL returns 200
        $this->get('/sites/pizzaria-bella-official')->assertStatus(200);
    }

    public function test_owner_can_export_static_html(): void
    {
        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Mumbai Spice Corner',
            'city' => 'Mumbai',
        ]);

        $generator = app(WebsiteGeneratorService::class);
        $generator->generateFullDraft($business);

        // Export as owner
        $response = $this->actingAs($user)->get(route('businesses.export', $business));
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/html; charset=UTF-8');
        $this->assertStringContainsString('attachment; filename="', $response->headers->get('Content-Disposition'));
        $response->assertSee('Mumbai Spice Corner');
    }
}
