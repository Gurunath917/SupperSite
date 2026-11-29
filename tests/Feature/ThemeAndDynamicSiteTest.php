<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\SiteDraft;
use App\Models\User;
use App\Services\PublishingService;
use App\Services\WebsiteGeneratorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemeAndDynamicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_page_loads_successfully_for_owner(): void
    {
        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Trattoria Bella Italia',
            'city' => 'Chicago, IL',
            'slug' => 'trattoria-bella-italia',
        ]);

        $generator = app(WebsiteGeneratorService::class);
        $generator->generateFullDraft($business);

        $response = $this->actingAs($user)->get(route('editor.index', $business));
        $response->assertStatus(200);
        $response->assertSee('Curated Color');
        $response->assertSee('Warm Tuscan');
        $response->assertSee('Attach Dish Photos to Menu Items');
    }

    public function test_owner_can_switch_color_theme(): void
    {
        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Trattoria Bella Italia',
            'city' => 'Chicago, IL',
            'slug' => 'trattoria-bella-italia',
        ]);

        $generator = app(WebsiteGeneratorService::class);
        $draft = $generator->generateFullDraft($business);

        $response = $this->actingAs($user)->post(route('editor.theme', $business), [
            'theme_id' => 'midnight_luxury',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $draft->refresh();
        $this->assertEquals('midnight_luxury', $draft->theme_config['id']);
        $this->assertEquals('#d4af37', $draft->theme_config['primary_color']);
        $this->assertTrue($draft->theme_config['is_dark']);
    }

    public function test_unauthorized_user_cannot_switch_theme(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();

        $business = Business::create([
            'user_id' => $owner->id,
            'name' => 'Trattoria Bella Italia',
            'city' => 'Chicago, IL',
            'slug' => 'trattoria-bella-italia',
        ]);

        $response = $this->actingAs($stranger)->post(route('editor.theme', $business), [
            'theme_id' => 'emerald_botanical',
        ]);

        $response->assertForbidden();
    }

    public function test_invalid_theme_id_is_rejected(): void
    {
        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Trattoria Bella Italia',
            'city' => 'Chicago, IL',
            'slug' => 'trattoria-bella-italia',
        ]);

        $generator = app(WebsiteGeneratorService::class);
        $generator->generateFullDraft($business);

        $response = $this->actingAs($user)->post(route('editor.theme', $business), [
            'theme_id' => 'non_existent_theme',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    public function test_public_site_renders_theme_and_dynamic_components(): void
    {
        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Trattoria Bella Italia',
            'city' => 'Chicago, IL',
            'slug' => 'trattoria-bella-italia',
        ]);

        $generator = app(WebsiteGeneratorService::class);
        $draft = $generator->generateFullDraft($business);
        $draft->theme_config = WebsiteGeneratorService::getAvailableThemes()['royal_saffron'];
        $draft->save();

        $publishing = app(PublishingService::class);
        $publishing->publish($business, $user);

        $response = $this->get('/sites/' . $business->slug);
        $response->assertStatus(200);
        $response->assertSee('Trattoria Bella Italia');
        $response->assertSee('#e11d48'); // Royal Saffron primary color
        $response->assertSee('Open Now');
        $response->assertSee('Reserve Table');
        $response->assertSee('cat-pill');
    }
}
