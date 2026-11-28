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
}
