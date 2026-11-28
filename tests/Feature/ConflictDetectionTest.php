<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Fact;
use App\Models\FactConflict;
use App\Models\Source;
use App\Models\User;
use App\Services\ConflictResolutionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConflictDetectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_two_selected_phone_candidates_produce_an_open_conflict(): void
    {
        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Mama Mia Trattoria',
            'city' => 'Chicago',
        ]);

        // Source 1 (Selected)
        $source1 = Source::create([
            'business_id' => $business->id,
            'type' => Source::TYPE_URL,
            'title' => 'Menu Page',
            'url' => 'https://example.com/menu',
            'is_selected' => true,
            'status' => Source::STATUS_PARSED,
        ]);

        // Source 2 (Selected)
        $source2 = Source::create([
            'business_id' => $business->id,
            'type' => Source::TYPE_PDF,
            'title' => 'Old Flyer.pdf',
            'is_selected' => true,
            'status' => Source::STATUS_PARSED,
        ]);

        // Fact 1: Phone A
        $fact1 = Fact::create([
            'business_id' => $business->id,
            'source_id' => $source1->id,
            'field_name' => 'phone',
            'fact_value' => '(312) 555-0101',
            'evidence_excerpt' => 'Call for reservations: (312) 555-0101',
            'status' => Fact::STATUS_PROPOSED,
        ]);

        // Fact 2: Phone B (Different)
        $fact2 = Fact::create([
            'business_id' => $business->id,
            'source_id' => $source2->id,
            'field_name' => 'phone',
            'fact_value' => '(312) 555-9999',
            'evidence_excerpt' => 'Order takeout at (312) 555-9999',
            'status' => Fact::STATUS_PROPOSED,
        ]);

        // Run conflict detection
        $service = app(ConflictResolutionService::class);
        $conflicts = $service->detectConflicts($business);

        // Assert that an open conflict was created
        $this->assertCount(1, $conflicts);
        $conflict = $conflicts->first();

        $this->assertEquals('phone', $conflict->field_name);
        $this->assertEquals(FactConflict::STATUS_OPEN, $conflict->status);
        $this->assertContains($fact1->id, $conflict->candidate_fact_ids);
        $this->assertContains($fact2->id, $conflict->candidate_fact_ids);

        // Now test resolving the conflict by choosing candidate 1
        $this->actingAs($user)
            ->post(route('conflicts.resolveCandidate', $conflict), [
                'selected_fact_id' => $fact1->id,
                'notes' => 'Current primary phone',
            ])
            ->assertRedirect();

        // Refresh models
        $fact1->refresh();
        $fact2->refresh();
        $conflict->refresh();

        // Assert chosen fact is confirmed, other is rejected, conflict is resolved
        $this->assertEquals(Fact::STATUS_CONFIRMED, $fact1->status);
        $this->assertEquals(Fact::STATUS_REJECTED, $fact2->status);
        $this->assertEquals(FactConflict::STATUS_RESOLVED, $conflict->status);
        $this->assertEquals($fact1->id, $conflict->resolved_fact_id);
    }

    public function test_conflict_can_be_resolved_with_manual_owner_override(): void
    {
        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Bistro Cafe',
            'city' => 'New York',
        ]);

        $source = Source::create([
            'business_id' => $business->id,
            'type' => Source::TYPE_URL,
            'is_selected' => true,
            'status' => Source::STATUS_PARSED,
        ]);

        $fact1 = Fact::create([
            'business_id' => $business->id,
            'source_id' => $source->id,
            'field_name' => 'address',
            'fact_value' => '100 Broadway, NY',
            'status' => Fact::STATUS_PROPOSED,
        ]);

        $fact2 = Fact::create([
            'business_id' => $business->id,
            'source_id' => $source->id,
            'field_name' => 'address',
            'fact_value' => '200 Broadway, NY',
            'status' => Fact::STATUS_PROPOSED,
        ]);

        $service = app(ConflictResolutionService::class);
        $service->detectConflicts($business);

        $conflict = FactConflict::where('business_id', $business->id)->first();
        $this->assertNotNull($conflict);

        // Resolve with manual override
        $this->actingAs($user)
            ->post(route('conflicts.resolveOverride', $conflict), [
                'override_value' => '300 Broadway, Suite 4, NY',
            ])
            ->assertRedirect();

        $conflict->refresh();
        $this->assertEquals(FactConflict::STATUS_RESOLVED, $conflict->status);
        $this->assertEquals('owner_override', $conflict->resolution_type);

        // Previous candidates are rejected
        $this->assertEquals(Fact::STATUS_REJECTED, $fact1->fresh()->status);
        $this->assertEquals(Fact::STATUS_REJECTED, $fact2->fresh()->status);

        // Verified facts pool now includes the override
        $overrideFact = Fact::find($conflict->resolved_fact_id);
        $this->assertEquals('300 Broadway, Suite 4, NY', $overrideFact->fact_value);
        $this->assertEquals(Fact::STATUS_CONFIRMED, $overrideFact->status);
    }
}
