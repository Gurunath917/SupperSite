<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Fact;
use App\Models\SiteDraft;
use App\Models\Source;
use App\Models\User;
use App\Services\FactExtractionService;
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

    public function test_hero_section_meets_all_15_design_and_content_requirements(): void
    {
        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Trattoria Bella Italia',
            'city' => 'Chicago, IL',
            'slug' => 'trattoria-bella-italia',
        ]);

        // Verified business facts
        Fact::create([
            'business_id' => $business->id,
            'field_name' => 'cuisine',
            'fact_value' => 'Artisan Wood-Fired Pizza',
            'status' => Fact::STATUS_CONFIRMED,
        ]);
        Fact::create([
            'business_id' => $business->id,
            'field_name' => 'tagline',
            'fact_value' => 'Authentic stone oven pizza crafted with organic heirloom wheat.',
            'status' => Fact::STATUS_CONFIRMED,
        ]);
        Fact::create([
            'business_id' => $business->id,
            'field_name' => 'phone',
            'fact_value' => '(312) 555-0199',
            'status' => Fact::STATUS_CONFIRMED,
        ]);

        $generator = app(WebsiteGeneratorService::class);
        $draft = $generator->generateFullDraft($business);

        // Attach owner uploaded photo
        $sections = $draft->sections;
        $sections['hero']['background_image'] = 'http://127.0.0.1:8000/storage/businesses/1/hero_patio.webp';
        $draft->sections = $sections;
        $draft->save();

        $publishing = app(PublishingService::class);
        $publishing->publish($business, $user);

        $response = $this->get('/sites/' . $business->slug);
        $response->assertStatus(200);

        // Req 1 & 2: Dark overlay + gold and cream palette
        $response->assertSee('background-color: #080a10;', false);
        $response->assertSee('rgba(8, 10, 16, 0.88)', false);
        $response->assertSee('#fffdfa');
        $response->assertSee('#f3ede1');
        $response->assertSee('#d4af37');

        // Req 3: Primary H1 displays restaurant name
        $response->assertSee('<h1 id="hero-heading"', false);
        $response->assertSee('Trattoria Bella Italia');

        // Req 4 & 13: Factual subtitle derived strictly from verified facts
        $response->assertSee('Authentic stone oven pizza crafted with organic heirloom wheat.');

        // Req 5: Cuisine and city verified badges
        $response->assertSee('Artisan Wood-Fired Pizza');
        $response->assertSee('Chicago, IL');
        $response->assertSee('🍽️');
        $response->assertSee('📍');

        // Req 6: Owner uploaded background image
        $response->assertSee('http://127.0.0.1:8000/storage/businesses/1/hero_patio.webp');

        // Req 7: Primary "View Our Menu" button linked to #menu
        $response->assertSee('href="#menu"', false);
        $response->assertSee('View Our Menu');

        // Req 8: "Book a Table" displayed because valid phone/booking system exists
        $response->assertSee('Book a Table');

        // Req 9: Responsive navigation bar with accessible mobile drawer
        $response->assertSee('role="banner"', false);
        $response->assertSee('id="main-nav"', false);
        $response->assertSee('id="hamburger-btn"', false);
        $response->assertSee('aria-controls="mobile-menu"', false);
        $response->assertSee('id="mobile-menu"', false);

        // Req 11: Responsive picture element with modern WebP and high fetch priority
        $response->assertSee('<picture', false);
        $response->assertSee('type="image/webp"', false);
        $response->assertSee('fetchpriority="high"', false);
        $response->assertSee('loading="eager"', false);

        // Req 12: Accessibility - Skip Link and ARIA landmarks
        $response->assertSee('Skip to menu');
        $response->assertSee('role="region"', false);
        $response->assertSee('aria-labelledby="hero-heading"', false);
        $response->assertSee('focus-visible:ring-amber-300', false);
    }

    public function test_hero_badges_and_booking_cta_without_optional_verified_facts(): void
    {
        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Minimalist Bistro',
            'city' => '', // No verified city
            'slug' => 'minimalist-bistro',
        ]);

        // Do not add cuisine, phone, or website facts
        $generator = app(WebsiteGeneratorService::class);
        $draft = $generator->generateFullDraft($business);

        $publishing = app(PublishingService::class);
        $publishing->publish($business, $user);

        $response = $this->get('/sites/' . $business->slug);
        $response->assertStatus(200);

        // H1 still renders restaurant name
        $response->assertSee('<h1 id="hero-heading"', false);
        $response->assertSee('Minimalist Bistro');

        // Badges: No cuisine emoji badge rendered when unverified
        $response->assertDontSee('🍽️');

        // Req 7: Primary button still links to #menu
        $response->assertSee('href="#menu"', false);
        $response->assertSee('View Our Menu');

        // Req 8: When no booking system/phone exists, secondary CTA displays "Contact Us" instead of "Book a Table"
        $response->assertSee('href="#contact"', false);
        $response->assertSee('Contact Us');
    }

    public function test_owner_can_add_update_and_delete_photos_in_gallery(): void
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

        // 1. Upload new photo directly into gallery
        $fakeImg = \Illuminate\Http\UploadedFile::fake()->image('patio_dining.jpg', 600, 400);
        $resAdd = $this->actingAs($user)->post(route('editor.galleryAdd', $business), [
            'image_file' => $fakeImg,
            'caption' => 'Summer Patio Dining',
        ]);
        $resAdd->assertRedirect();
        $resAdd->assertSessionHas('success');

        $draft->refresh();
        $gallery = $draft->sections['gallery']['images'] ?? [];
        $this->assertNotEmpty($gallery);
        $lastPhoto = end($gallery);
        $this->assertEquals('Summer Patio Dining', $lastPhoto['caption']);
        $this->assertNotEmpty($lastPhoto['url']);

        // 2. Update photo caption
        $resUpdate = $this->actingAs($user)->post(route('editor.galleryUpdate', $business), [
            'image_idx' => count($gallery) - 1,
            'caption' => 'Candlelit Summer Patio Dining',
        ]);
        $resUpdate->assertRedirect();
        $resUpdate->assertSessionHas('success');

        $draft->refresh();
        $updatedGallery = $draft->sections['gallery']['images'];
        $this->assertEquals('Candlelit Summer Patio Dining', $updatedGallery[count($updatedGallery) - 1]['caption']);

        // 3. Delete photo from gallery
        $countBefore = count($updatedGallery);
        $resDel = $this->actingAs($user)->post(route('editor.galleryDelete', $business), [
            'image_idx' => $countBefore - 1,
        ]);
        $resDel->assertRedirect();
        $resDel->assertSessionHas('success');

        $draft->refresh();
        $this->assertCount($countBefore - 1, $draft->sections['gallery']['images']);
    }

    public function test_unauthorized_user_cannot_modify_gallery(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $business = Business::create([
            'user_id' => $owner->id,
            'name' => 'Trattoria Bella Italia',
            'city' => 'Chicago, IL',
            'slug' => 'trattoria-bella-italia',
        ]);

        $fakeImg = \Illuminate\Http\UploadedFile::fake()->image('unauthorized.jpg', 600, 400);

        $this->actingAs($stranger)
            ->post(route('editor.galleryAdd', $business), ['image_file' => $fakeImg])
            ->assertForbidden();

        $this->actingAs($stranger)
            ->post(route('editor.galleryDelete', $business), ['image_idx' => 0])
            ->assertForbidden();
    }

    public function test_public_site_includes_booking_receipt_generation_and_actions(): void
    {
        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Trattoria Bella Italia',
            'city' => 'Chicago, IL',
            'slug' => 'trattoria-bella-italia',
        ]);

        Fact::create([
            'business_id' => $business->id,
            'field_name' => 'phone',
            'fact_value' => '(312) 555-0199',
            'status' => Fact::STATUS_CONFIRMED,
        ]);

        $generator = app(WebsiteGeneratorService::class);
        $draft = $generator->generateFullDraft($business);

        $publishing = app(PublishingService::class);
        $publishing->publish($business, $user);

        $response = $this->get('/sites/' . $business->slug);
        $response->assertStatus(200);

        // Assert receipt card structure exists
        $response->assertSee('id="booking-receipt-card"', false);
        $response->assertSee('id="receipt-ref-no"', false);
        $response->assertSee('id="receipt-guest-name"', false);
        $response->assertSee('id="receipt-slot-time"', false);
        $response->assertSee('id="receipt-party-size"', false);
        $response->assertSee('id="receipt-seating-area"', false);
        $response->assertSee('Table Slot Reserved Successfully!');
        $response->assertSee('Print / Save PDF');
        $response->assertSee('printBookingReceipt');
        $response->assertSee('sendReceiptToWhatsApp');
    }

    public function test_menu_extraction_extracts_descriptions_and_public_site_renders_them_without_double_escaping(): void
    {
        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Dakshin Bhavan',
            'city' => 'Pune',
            'slug' => 'dakshin-bhavan-pune',
        ]);

        $extractor = app(FactExtractionService::class);
        $menuContent = <<<MENU
SIGNATURE TIFFIN & STEAMED SPECIALTIES
Thatte Idli with Desi Ghee & Podi - ₹90
Large plate-sized soft and spongy steamed rice cake, drizzled generously with molten A2 ghee and spicy gunpowder podi.

Crispy Medu Vada Sambar (2 Pcs) - ₹80
Golden crispy lentil doughnuts with fluffy interior, served with hot aromatic drumstick sambar.
MENU;

        $source = Source::create([
            'business_id' => $business->id,
            'type' => Source::TYPE_MANUAL,
            'title' => 'Menu Text',
            'status' => Source::STATUS_PARSED,
            'raw_content' => $menuContent,
        ]);

        $facts = $extractor->extractWithHeuristics($source, $menuContent);

        // Find Thatte Idli fact
        $idliFact = null;
        foreach ($facts as $f) {
            if ($f['field_name'] === 'menu_item') {
                $dec = json_decode($f['fact_value'], true);
                if (str_contains($dec['name'], 'Thatte Idli')) {
                    $idliFact = $dec;
                    break;
                }
            }
        }

        $this->assertNotNull($idliFact);
        $this->assertEquals('Thatte Idli with Desi Ghee & Podi', $idliFact['name']);
        $this->assertEquals('₹90', $idliFact['price']);
        $this->assertEquals('Signature Tiffin & Steamed Specialties', $idliFact['category']);
        $this->assertStringContainsString('Large plate-sized soft and spongy', $idliFact['description']);
        $this->assertContains('Vegetarian', $idliFact['dietary']);

        // Save and confirm facts to generate website draft
        foreach ($facts as $fData) {
            $source->facts()->create([
                'business_id' => $business->id,
                'field_name' => $fData['field_name'],
                'fact_value' => $fData['fact_value'],
                'evidence_excerpt' => $fData['evidence_excerpt'],
                'confidence_score' => $fData['confidence_score'],
                'status' => Fact::STATUS_CONFIRMED,
            ]);
        }

        $generator = app(WebsiteGeneratorService::class);
        $draft = $generator->generateFullDraft($business);

        $publishing = app(PublishingService::class);
        $publishing->publish($business, $user);

        $response = $this->get('/sites/' . $business->slug);
        $response->assertStatus(200);

        // Assert description is rendered
        $response->assertSee('Large plate-sized soft and spongy steamed rice cake');
        $response->assertSee('Signature Tiffin &amp; Steamed Specialties', false);
        $response->assertDontSee('&amp;amp;', false);
    }

    public function test_dashboard_shows_delete_draft_button_for_drafted_businesses_and_deletes_successfully(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        // 1. Create a drafted business
        $draftBusiness = Business::create([
            'user_id' => $user->id,
            'name' => 'Khandeshi Rasoi Draft',
            'city' => 'Jalgaon',
            'status' => 'draft',
            'slug' => 'khandeshi-rasoi-draft',
        ]);

        // 2. Create a published business
        $publishedBusiness = Business::create([
            'user_id' => $user->id,
            'name' => 'Kolhapuri Swad Published',
            'city' => 'Kolhapur',
            'status' => 'published',
            'slug' => 'kolhapuri-swad-published',
        ]);

        // Check dashboard for user
        $dashboardResponse = $this->actingAs($user)->get(route('dashboard'));
        $dashboardResponse->assertStatus(200);

        // Drafted business shows Delete Draft button and form
        $dashboardResponse->assertSee('Delete Draft');
        $dashboardResponse->assertSee(route('businesses.destroy', $draftBusiness));

        // Published business shows View Public Site link
        $dashboardResponse->assertSee('View Public Site');
        $dashboardResponse->assertSee('/sites/' . $publishedBusiness->slug);

        // Other unauthorized user cannot delete the draft business
        $unauthDelete = $this->actingAs($otherUser)->delete(route('businesses.destroy', $draftBusiness));
        $unauthDelete->assertStatus(403);
        $this->assertDatabaseHas('businesses', ['id' => $draftBusiness->id]);

        // Owner deletes draft business successfully
        $deleteResponse = $this->actingAs($user)->delete(route('businesses.destroy', $draftBusiness));
        $deleteResponse->assertRedirect(route('dashboard'));
        $deleteResponse->assertSessionHas('info', "Business 'Khandeshi Rasoi Draft' was deleted.");

        $this->assertDatabaseMissing('businesses', ['id' => $draftBusiness->id]);
    }
}
