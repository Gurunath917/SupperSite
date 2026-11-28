<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Source;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SourceSelectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_candidate_search_results_start_unselected(): void
    {
        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Luigi Cafe',
            'city' => 'Austin',
        ]);

        $candidate = Source::create([
            'business_id' => $business->id,
            'type' => Source::TYPE_TAVILY,
            'title' => 'Luigi Cafe Austin Reviews',
            'url' => 'https://example.com/luigi-austin',
            'is_selected' => false,
            'status' => Source::STATUS_CANDIDATE,
            'raw_content' => 'Delicious espresso and pastries in downtown Austin.',
        ]);

        $this->assertFalse($candidate->is_selected);
        $this->assertEquals(Source::STATUS_CANDIDATE, $candidate->status);

        // Owner reviews and selects the candidate
        $this->actingAs($user)
            ->post(route('sources.toggle', $candidate), [
                'is_selected' => '1',
            ])
            ->assertRedirect();

        $candidate->refresh();
        $this->assertTrue($candidate->is_selected);
        $this->assertEquals(Source::STATUS_PARSED, $candidate->status);
    }
}
