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
        $response->assertSee('Visual Dish Photo Manager');
        $response->assertSee('Hero Section Business Background Image');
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

    public function test_owner_can_set_and_remove_hero_background_image(): void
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

        // Set background from URL
        $testImgUrl = 'http://127.0.0.1:8000/storage/businesses/1/test_bg.jpg';
        $res = $this->actingAs($user)->post(route('editor.heroBackground', $business), [
            'background_url' => $testImgUrl,
        ]);
        $res->assertRedirect();
        $res->assertSessionHas('success');

        $draft->refresh();
        $this->assertEquals($testImgUrl, $draft->sections['hero']['background_image']);

        // Remove background
        $resRemove = $this->actingAs($user)->post(route('editor.heroBackground', $business), [
            'remove_background' => '1',
        ]);
        $resRemove->assertRedirect();
        $draft->refresh();
        $this->assertNull($draft->sections['hero']['background_image']);
    }

    public function test_owner_can_attach_and_remove_dish_photo(): void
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

        $testDishImg = 'http://127.0.0.1:8000/storage/businesses/1/dish_pasta.jpg';

        // Attach dish photo
        $res = $this->actingAs($user)->post(route('editor.dishPhoto', $business), [
            'category_idx' => 0,
            'dish_idx' => 0,
            'dish_url' => $testDishImg,
        ]);
        $res->assertRedirect();
        $res->assertSessionHas('success');

        $draft->refresh();
        $this->assertEquals($testDishImg, $draft->sections['menu']['categories'][0]['items'][0]['image']);

        // Remove dish photo
        $resRemove = $this->actingAs($user)->post(route('editor.dishPhoto', $business), [
            'category_idx' => 0,
            'dish_idx' => 0,
            'remove' => '1',
        ]);
        $resRemove->assertRedirect();

        $draft->refresh();
        $this->assertNull($draft->sections['menu']['categories'][0]['items'][0]['image']);
    }

    public function test_hero_renders_background_photo_and_decodes_badge_entities(): void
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

        $sections = $draft->sections;
        $sections['hero']['background_image'] = 'http://127.0.0.1:8000/storage/hero_dining.jpg';
        $sections['hero']['badge'] = 'WOOD-FIRED PIZZA &amp; HANDMADE PASTA - CHICAGO, IL';
        $draft->sections = $sections;
        $draft->save();

        $publishing = app(PublishingService::class);
        $publishing->publish($business, $user);

        $response = $this->get('/sites/' . $business->slug);
        $response->assertStatus(200);
        $response->assertSee('hero_dining.jpg');
        $response->assertSee('WOOD-FIRED PIZZA & HANDMADE PASTA');
        $response->assertDontSee('&AMP;');
    }

    public function test_pipeline_image_upload_automatically_populates_hero_and_gallery_in_draft(): void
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

        $fakeImage = \Illuminate\Http\UploadedFile::fake()->image('dining_room.jpg', 600, 400);

        $response = $this->actingAs($user)->post(route('sources.upload', $business), [
            'file' => $fakeImage,
        ]);
        $response->assertRedirect();

        $draft->refresh();
        $this->assertNotEmpty($draft->sections['hero']['background_image']);
        $this->assertCount(1, $draft->sections['gallery']['images']);
        $this->assertEquals($draft->sections['hero']['background_image'], $draft->sections['gallery']['images'][0]['url']);
    }
}
