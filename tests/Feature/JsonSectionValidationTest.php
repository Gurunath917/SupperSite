<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\SiteDraft;
use App\Models\User;
use App\Services\WebsiteGeneratorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JsonSectionValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_json_section_update_is_saved_in_draft(): void
    {
        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Cozy Diner',
            'city' => 'Denver',
        ]);

        $generator = app(WebsiteGeneratorService::class);
        $draft = $generator->generateFullDraft($business);

        $newHero = [
            'badge' => 'Family Owned Diner',
            'headline' => 'The Best Breakfast in Denver',
            'subheadline' => 'Serving hot pancakes and strong coffee since 1995.',
            'cta_primary_text' => 'See Morning Menu',
            'cta_primary_link' => '#menu',
            'cta_secondary_text' => 'Get Directions',
            'cta_secondary_link' => '#hours',
            'hero_image' => null,
        ];

        $this->actingAs($user)
            ->post(route('editor.updateSection', [$business, 'hero']), [
                'section_json' => json_encode($newHero),
            ])
            ->assertRedirect();

        $draft->refresh();
        $this->assertEquals('The Best Breakfast in Denver', $draft->sections['hero']['headline']);
        $this->assertEquals('Family Owned Diner', $draft->sections['hero']['badge']);
    }

    public function test_invalid_json_is_rejected_without_corrupting_draft(): void
    {
        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Cozy Diner',
            'city' => 'Denver',
        ]);

        $generator = app(WebsiteGeneratorService::class);
        $draft = $generator->generateFullDraft($business);

        $originalHeadline = $draft->sections['hero']['headline'];

        // Submit malformed JSON (missing closing brace)
        $this->actingAs($user)
            ->post(route('editor.updateSection', [$business, 'hero']), [
                'section_json' => '{"headline": "Broken JSON',
            ])
            ->assertSessionHas('error');

        $draft->refresh();
        // Preserves original headline
        $this->assertEquals($originalHeadline, $draft->sections['hero']['headline']);
    }
}
