<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Fact;
use App\Models\SiteDraft;
use Exception;
use Illuminate\Support\Facades\Log;

class WebsiteGeneratorService
{
    protected GeminiService $gemini;

    public function __construct(GeminiService $gemini)
    {
        $this->gemini = $gemini;
    }

    /**
     * Gather verified (confirmed) facts only.
     * STRICT REQUIREMENT: Website generation receives ONLY confirmed facts!
     */
    public function getVerifiedFactPayload(Business $business): array
    {
        $confirmed = Fact::where('business_id', $business->id)
            ->where('status', Fact::STATUS_CONFIRMED)
            ->get();

        $payload = [
            'business_name' => $business->name,
            'city' => $business->city,
            'phone' => null,
            'address' => null,
            'email' => null,
            'website' => null,
            'opening_hours' => null,
            'cuisine' => $business->category,
            'tagline' => null,
            'about' => null,
            'menu_items' => [],
            'features' => [],
            'gallery_images' => [],
        ];

        foreach ($confirmed as $fact) {
            switch ($fact->field_name) {
                case 'phone':
                case 'address':
                case 'email':
                case 'website':
                case 'opening_hours':
                case 'cuisine':
                case 'tagline':
                case 'about':
                    $payload[$fact->field_name] = $fact->fact_value;
                    break;

                case 'menu_item':
                    $decoded = json_decode($fact->fact_value, true);
                    if (is_array($decoded)) {
                        $payload['menu_items'][] = $decoded;
                    } else {
                        $payload['menu_items'][] = ['name' => $fact->fact_value, 'price' => ''];
                    }
                    break;

                case 'feature':
                    $payload['features'][] = $fact->fact_value;
                    break;
            }
        }

        // Add gallery images uploaded and verified by owner
        $images = $business->galleryImages()->get();
        foreach ($images as $img) {
            $payload['gallery_images'][] = [
                'id' => $img->id,
                'title' => $img->title,
                'url' => $img->storage_url,
            ];
        }

        return $payload;
    }

    /**
     * Generate or update the full website draft using verified facts.
     */
    public function generateFullDraft(Business $business, ?string $customNotes = null): SiteDraft
    {
        $verified = $this->getVerifiedFactPayload($business);

        $sections = null;
        if ($this->gemini->isConfigured()) {
            try {
                $sections = $this->generateWithGemini($business, $verified, $customNotes);
            } catch (Exception $e) {
                Log::warning("Gemini website draft generation failed: " . $e->getMessage() . ". Using structured deterministic generator.");
                $sections = $this->generateDeterministic($business, $verified);
            }
        } else {
            $sections = $this->generateDeterministic($business, $verified);
        }

        // Default theme
        $theme = [
            'theme_style' => 'warm_bistro',
            'primary_color' => '#d97706', // amber-600
            'accent_color' => '#b45309',  // amber-700
            'background_color' => '#fffbeb', // amber-50
            'font_heading' => 'Playfair Display, Georgia, serif',
            'font_body' => 'Inter, system-ui, sans-serif',
        ];

        // Save as new draft or increment version
        $latestDraft = $business->latestDraft;
        $version = $latestDraft ? ($latestDraft->version + 1) : 1;

        $draft = SiteDraft::create([
            'business_id' => $business->id,
            'sections' => $sections,
            'theme_config' => $theme,
            'version' => $version,
        ]);

        $business->status = 'draft_ready';
        $business->save();

        return $draft;
    }

    /**
     * Regenerate a single section using verified facts and owner instructions.
     */
    public function regenerateSection(SiteDraft $draft, string $sectionKey, ?string $instructions = null): SiteDraft
    {
        $business = $draft->business;
        $verified = $this->getVerifiedFactPayload($business);
        $currentSections = $draft->sections ?? [];

        $newSectionContent = null;
        if ($this->gemini->isConfigured()) {
            try {
                $newSectionContent = $this->regenerateSectionWithGemini($business, $verified, $sectionKey, $currentSections[$sectionKey] ?? [], $instructions);
            } catch (Exception $e) {
                Log::warning("Gemini section regeneration failed: " . $e->getMessage() . ". Using deterministic update.");
                $defaultSections = $this->generateDeterministic($business, $verified);
                $newSectionContent = $defaultSections[$sectionKey] ?? ($currentSections[$sectionKey] ?? []);
            }
        } else {
            $defaultSections = $this->generateDeterministic($business, $verified);
            $newSectionContent = $defaultSections[$sectionKey] ?? ($currentSections[$sectionKey] ?? []);
        }

        $currentSections[$sectionKey] = $newSectionContent;

        // Update draft
        $draft->sections = $currentSections;
        $draft->save();

        return $draft;
    }

    /**
     * AI generation with Gemini enforcing grounded fact constraint.
     */
    protected function generateWithGemini(Business $business, array $verified, ?string $customNotes): array
    {
        $systemPrompt = <<<PROMPT
You are an expert website copywriter and designer for local restaurants and businesses.
GOLDEN RULE: NEVER INVENT FACTS.
You are given a JSON object of VERIFIED FACTS confirmed by the business owner.
Do NOT invent phone numbers, street addresses, opening hours, or email addresses that are not present.
If a field is missing, use empty strings or sensible generic descriptions (e.g. "Contact us for hours"), NEVER fabricate specific data.
Generate engaging, polished, professional website copy structured into JSON sections.

Schema required:
{
  "hero": {
    "badge": string,
    "headline": string,
    "subheadline": string,
    "cta_primary_text": string,
    "cta_primary_link": string,
    "cta_secondary_text": string,
    "cta_secondary_link": string,
    "hero_image": string|null
  },
  "about": {
    "title": string,
    "tagline": string,
    "story": string,
    "highlights": [string]
  },
  "menu": {
    "title": string,
    "description": string,
    "categories": [
      {
        "category_name": string,
        "items": [
          {
            "name": string,
            "price": string,
            "description": string,
            "dietary": [string]
          }
        ]
      }
    ]
  },
  "hours_location": {
    "title": string,
    "address": string,
    "phone": string,
    "email": string,
    "hours": string,
    "directions_note": string
  },
  "gallery": {
    "title": string,
    "subtitle": string,
    "images": [
      {"url": string, "caption": string}
    ]
  },
  "contact": {
    "title": string,
    "message": string,
    "phone": string,
    "email": string,
    "reservation_cta": string
  }
}
PROMPT;

        $userPrompt = "Verified Facts:\n" . json_encode($verified, JSON_PRETTY_PRINT);
        if (!empty($customNotes)) {
            $userPrompt .= "\n\nOwner Design Notes: " . $customNotes;
        }

        return $this->gemini->generateStructuredJson($systemPrompt, $userPrompt);
    }

    /**
     * Regenerate a single section with Gemini.
     */
    protected function regenerateSectionWithGemini(Business $business, array $verified, string $sectionKey, array $currentSection, ?string $instructions): array
    {
        $systemPrompt = <<<PROMPT
You are an expert restaurant website copywriter.
Regenerate ONLY the "{$sectionKey}" section for this business.
GOLDEN RULE: NEVER INVENT FACTS. Ground your copy strictly in the provided verified facts.
Return a single JSON object containing only the fields appropriate for the "{$sectionKey}" section.
PROMPT;

        $userPrompt = "Verified Facts:\n" . json_encode($verified, JSON_PRETTY_PRINT) . "\n\nCurrent Section Content:\n" . json_encode($currentSection, JSON_PRETTY_PRINT);
        if (!empty($instructions)) {
            $userPrompt .= "\n\nOwner Instructions: " . $instructions;
        }

        return $this->gemini->generateStructuredJson($systemPrompt, $userPrompt);
    }

    /**
     * High quality deterministic website generator grounded in verified facts.
     */
    public function generateDeterministic(Business $business, array $verified): array
    {
        $cuisine = $verified['cuisine'] ?: 'Restaurant & Culinary Experience';
        $tagline = $verified['tagline'] ?: "Fresh, authentic flavors crafted with passion in {$business->city}.";
        $aboutText = $verified['about'] ?: "Welcome to {$business->name}, where quality ingredients and culinary passion come together in the heart of {$business->city}. We are dedicated to providing our guests with an unforgettable dining experience.";

        // Menu items categorization
        $categories = [];
        $rawItems = $verified['menu_items'] ?: [];

        if (empty($rawItems)) {
            // Default sample items if no menu was in sources
            $categories[] = [
                'category_name' => 'Signature Offerings',
                'items' => [
                    [
                        'name' => 'Chef\'s Daily Special',
                        'price' => 'Seasonal',
                        'description' => 'Prepared fresh daily with seasonal local ingredients.',
                        'dietary' => ['Chef Recommended'],
                    ],
                    [
                        'name' => 'House Tasting Selection',
                        'price' => 'Market Price',
                        'description' => 'A curated selection of our finest house specialties.',
                        'dietary' => [],
                    ],
                ],
            ];
        } else {
            $grouped = [];
            foreach ($rawItems as $item) {
                $cat = !empty($item['category']) ? $item['category'] : 'Main Dishes';
                $grouped[$cat][] = [
                    'name' => $item['name'] ?? 'House Specialty',
                    'price' => $item['price'] ?? '',
                    'description' => $item['description'] ?? '',
                    'dietary' => is_array($item['dietary'] ?? null) ? $item['dietary'] : [],
                ];
            }
            foreach ($grouped as $catName => $items) {
                $categories[] = [
                    'category_name' => $catName,
                    'items' => $items,
                ];
            }
        }

        // Gallery images
        $galleryImages = [];
        foreach ($verified['gallery_images'] as $img) {
            $galleryImages[] = [
                'url' => $img['url'],
                'caption' => $img['title'] ?: $business->name,
            ];
        }

        $heroImage = !empty($galleryImages[0]['url']) ? $galleryImages[0]['url'] : null;

        return [
            'hero' => [
                'badge' => $cuisine . ' · ' . $business->city,
                'headline' => $business->name,
                'subheadline' => $tagline,
                'cta_primary_text' => 'View Our Menu',
                'cta_primary_link' => '#menu',
                'cta_secondary_text' => 'Hours & Location',
                'cta_secondary_link' => '#hours',
                'hero_image' => $heroImage,
            ],
            'about' => [
                'title' => 'Our Story',
                'tagline' => 'Crafted with Passion in ' . $business->city,
                'story' => $aboutText,
                'highlights' => !empty($verified['features']) ? $verified['features'] : [
                    'Locally sourced premium ingredients',
                    'Warm, welcoming dining atmosphere',
                    'Dedicated to culinary craftsmanship',
                ],
            ],
            'menu' => [
                'title' => 'Our Menu',
                'description' => 'Explore our culinary creations, made to order using fresh, verified ingredients.',
                'categories' => $categories,
            ],
            'hours_location' => [
                'title' => 'Hours & Location',
                'address' => $verified['address'] ?: 'Contact us for address details',
                'phone' => $verified['phone'] ?: 'Contact us for phone reservations',
                'email' => $verified['email'] ?: '',
                'hours' => $verified['opening_hours'] ?: 'Please call ahead for today\'s operating hours',
                'directions_note' => 'Conveniently located in ' . $business->city . '. Street and nearby parking available.',
            ],
            'gallery' => [
                'title' => 'Photo Gallery',
                'subtitle' => 'A glimpse into our kitchen, ambiance, and dining experience.',
                'images' => $galleryImages,
            ],
            'contact' => [
                'title' => 'Reservations & Inquiries',
                'message' => 'We look forward to serving you at ' . $business->name . '. For large parties, private events, or reservations, please contact us directly.',
                'phone' => $verified['phone'] ?: '',
                'email' => $verified['email'] ?: '',
                'reservation_cta' => 'Call to Reserve',
            ],
        ];
    }
}
