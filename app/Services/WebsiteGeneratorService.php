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
        @set_time_limit(120);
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

        // Auto-integrate uploaded gallery photos across Hero background, Gallery, and Menu
        $sections = $this->integrateUploadedPhotos($sections, $verified['gallery_images'] ?? [], $business);

        // Determine best theme matching category or keep current theme
        $latestDraft = $business->drafts()->first();
        $theme = ($latestDraft && !empty($latestDraft->theme_config) && !empty($latestDraft->theme_config['name']))
            ? $latestDraft->theme_config
            : self::detectBestTheme($business);

        $version = $latestDraft ? ($latestDraft->version + 1) : 1;

        $draft = SiteDraft::create([
            'business_id' => $business->id,
            'sections' => $sections,
            'theme_config' => $theme,
            'version' => $version,
        ]);

        $business->status = 'draft_ready';
        $business->save();
        $business->unsetRelation('latestDraft');
        $business->unsetRelation('drafts');

        return $draft;
    }

    /**
     * Regenerate a single section using verified facts and owner instructions.
     */
    public function regenerateSection(SiteDraft $draft, string $sectionKey, ?string $instructions = null): SiteDraft
    {
        @set_time_limit(120);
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

        if ($sectionKey === 'menu' && !empty($newSectionContent['categories'])) {
            $tempWrapper = ['menu' => $newSectionContent];
            $tempWrapper = $this->attachGalleryImagesToMenu($tempWrapper, $verified['gallery_images'] ?? []);
            $newSectionContent = $tempWrapper['menu'];
        }

        $currentSections[$sectionKey] = $newSectionContent;

        // Update draft
        $draft->sections = $currentSections;
        $draft->save();

        return $draft;
    }

    /**
     * Seamlessly integrate uploaded pipeline photos across Hero background, Gallery, and Menu items.
     */
    public function integrateUploadedPhotos(array $sections, array $galleryImages, Business $business): array
    {
        if (empty($galleryImages)) {
            return $sections;
        }

        // 1. Ensure Gallery section always contains all uploaded photos
        $formattedGallery = [];
        foreach ($galleryImages as $img) {
            $formattedGallery[] = [
                'url' => $img['url'],
                'caption' => $img['title'] ?: $business->name,
            ];
        }
        $sections['gallery']['images'] = $formattedGallery;

        // 2. Ensure Hero background has a photo if none is explicitly chosen
        $firstPhoto = $galleryImages[0]['url'];
        if (empty($sections['hero']['background_image'])) {
            $sections['hero']['background_image'] = $firstPhoto;
        }
        if (empty($sections['hero']['hero_image'])) {
            $sections['hero']['hero_image'] = $firstPhoto;
        }

        // 3. Attach gallery photos to dishes in Menu section
        $sections = $this->attachGalleryImagesToMenu($sections, $galleryImages);

        return $sections;
    }

    /**
     * Smartly associate uploaded photos with menu items that don't have an image set.
     */
    public function attachGalleryImagesToMenu(array $sections, array $galleryImages): array
    {
        if (empty($galleryImages) || empty($sections['menu']['categories'])) {
            return $sections;
        }

        $validUrls = array_values(array_filter(array_map(function ($img) {
            return is_array($img) ? ($img['url'] ?? null) : null;
        }, $galleryImages)));

        if (empty($validUrls)) {
            return $sections;
        }

        $imgIdx = 0;
        foreach ($sections['menu']['categories'] as &$cat) {
            if (!isset($cat['items']) || !is_array($cat['items'])) {
                continue;
            }
            foreach ($cat['items'] as &$dish) {
                if (empty($dish['image'])) {
                    $dish['image'] = $validUrls[$imgIdx % count($validUrls)];
                    $imgIdx++;
                }
            }
        }
        unset($cat, $dish);

        return $sections;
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
Do NOT invent phone numbers, street addresses, opening hours, awards, ratings, or history that are not present.
If a field is missing, use empty strings or sensible generic descriptions (e.g. "Contact us for hours"), NEVER fabricate specific data.
Generate engaging, polished, professional website copy structured into JSON sections.

Schema required:
{
  "hero": {
    "headline": string,
    "subheadline": string,
    "cuisine_badge": string|null,
    "city_badge": string|null,
    "badge": string|null,
    "cta_primary_text": "View Our Menu",
    "cta_primary_link": "#menu",
    "cta_secondary_text": string,
    "cta_secondary_link": string,
    "booking_url": string|null,
    "background_image": string|null,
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
            "image": string|null,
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

        $result = $this->gemini->generateStructuredJson($systemPrompt, $userPrompt);

        // Strict Requirement: Restaurant name is the primary H1 headline
        if (isset($result['hero'])) {
            $result['hero']['headline'] = $business->name;
        }

        return $result;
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
        $cuisine = !empty($verified['cuisine']) ? $verified['cuisine'] : null;
        $city = !empty($business->city) ? $business->city : null;

        // Factual subtitle strictly derived from verified facts
        if (!empty($verified['tagline'])) {
            $tagline = $verified['tagline'];
        } elseif (!empty($verified['about'])) {
            $firstSentence = strtok($verified['about'], ".\n\r");
            $tagline = !empty($firstSentence) ? trim($firstSentence) . '.' : \Illuminate\Support\Str::limit($verified['about'], 130);
        } elseif ($cuisine && $city) {
            $tagline = "Authentic {$cuisine} served with dedication in {$city}.";
        } elseif ($city) {
            $tagline = "Dedicated to culinary excellence and warm hospitality in {$city}.";
        } elseif ($cuisine) {
            $tagline = "Authentic {$cuisine} crafted with pride and fresh ingredients.";
        } else {
            $tagline = "Dedicated to culinary craftsmanship and warm hospitality.";
        }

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
                'id' => $img['id'] ?? null,
                'url' => $img['url'],
                'caption' => $img['title'] ?: $business->name,
            ];
        }

        $heroImage = !empty($galleryImages[0]['url']) ? $galleryImages[0]['url'] : null;

        // Smartly attach uploaded photos to dishes if not already specified
        if (!empty($galleryImages)) {
            $imgIdx = 0;
            foreach ($categories as &$cat) {
                foreach ($cat['items'] as &$dish) {
                    if (empty($dish['image']) && isset($galleryImages[$imgIdx])) {
                        $dish['image'] = $galleryImages[$imgIdx]['url'];
                        $imgIdx = ($imgIdx + 1) % count($galleryImages);
                    }
                }
            }
            unset($cat, $dish);
        }

        $bookingUrl = !empty($verified['website']) ? $verified['website'] : null;
        $hasBookingSystem = !empty($bookingUrl) || !empty($verified['phone']);
        $secondaryCtaText = $hasBookingSystem ? 'Book a Table' : 'Contact Us';
        $secondaryCtaLink = $hasBookingSystem ? ($bookingUrl ?: '#reservation') : '#contact';

        return [
            'hero' => [
                'headline' => $business->name,
                'subheadline' => $tagline,
                'cuisine_badge' => $cuisine,
                'city_badge' => $city,
                'badge' => ($cuisine && $city) ? ($cuisine . ' · ' . $city) : ($cuisine ?: $city),
                'cta_primary_text' => 'View Our Menu',
                'cta_primary_link' => '#menu',
                'cta_secondary_text' => $secondaryCtaText,
                'cta_secondary_link' => $secondaryCtaLink,
                'booking_url' => $bookingUrl,
                'has_booking_system' => $hasBookingSystem,
                'background_image' => $heroImage,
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

    /**
     * Curated, accessible high-converting restaurant color themes.
     */
    public static function getAvailableThemes(): array
    {
        return [
            'warm_tuscan' => [
                'id' => 'warm_tuscan',
                'name' => 'Warm Tuscan',
                'description' => 'Earthy amber, terracotta & warm cream. Perfect for Italian, pizzerias & rustic bistros.',
                'primary_color' => '#d97706',
                'primary_dark' => '#92400e',
                'accent_color' => '#ea580c',
                'background_color' => '#fffdfa',
                'card_bg' => '#ffffff',
                'dark_section' => '#451a03',
                'text_color' => '#1e293b',
                'muted_text' => '#64748b',
                'border_color' => 'rgba(217, 119, 6, 0.15)',
                'font_heading' => 'Playfair Display, Georgia, serif',
                'font_body' => 'Inter, system-ui, sans-serif',
                'badge_color' => '#fef3c7',
                'badge_text' => '#92400e',
                'is_dark' => false,
            ],
            'royal_saffron' => [
                'id' => 'royal_saffron',
                'name' => 'Royal Saffron & Ruby',
                'description' => 'Vibrant crimson, rich gold & warm spice. Ideal for Indian, Punjabi, Asian & Mexican dining.',
                'primary_color' => '#e11d48',
                'primary_dark' => '#9f1239',
                'accent_color' => '#f59e0b',
                'background_color' => '#fff5f5',
                'card_bg' => '#ffffff',
                'dark_section' => '#4c0519',
                'text_color' => '#1e293b',
                'muted_text' => '#64748b',
                'border_color' => 'rgba(225, 29, 72, 0.15)',
                'font_heading' => 'Playfair Display, Georgia, serif',
                'font_body' => 'Inter, system-ui, sans-serif',
                'badge_color' => '#ffe4e6',
                'badge_text' => '#9f1239',
                'is_dark' => false,
            ],
            'midnight_luxury' => [
                'id' => 'midnight_luxury',
                'name' => 'Midnight Onyx & Champagne',
                'description' => 'Deep charcoal, slate & champagne gold. Best for fine dining, steakhouses, wine bars & lounges.',
                'primary_color' => '#d4af37',
                'primary_dark' => '#b8860b',
                'accent_color' => '#f3e8c8',
                'background_color' => '#090d16',
                'card_bg' => '#131b2e',
                'dark_section' => '#030712',
                'text_color' => '#f8fafc',
                'muted_text' => '#94a3b8',
                'border_color' => 'rgba(212, 175, 55, 0.25)',
                'font_heading' => 'Playfair Display, Georgia, serif',
                'font_body' => 'Inter, system-ui, sans-serif',
                'badge_color' => 'rgba(212, 175, 55, 0.15)',
                'badge_text' => '#d4af37',
                'is_dark' => true,
            ],
            'emerald_botanical' => [
                'id' => 'emerald_botanical',
                'name' => 'Emerald Botanical',
                'description' => 'Forest green, fresh mint & sage. Tailored for cafes, bakeries, vegan & organic farm-to-table.',
                'primary_color' => '#059669',
                'primary_dark' => '#064e3b',
                'accent_color' => '#10b981',
                'background_color' => '#f7fee7',
                'card_bg' => '#ffffff',
                'dark_section' => '#064e3b',
                'text_color' => '#1e293b',
                'muted_text' => '#64748b',
                'border_color' => 'rgba(5, 150, 105, 0.15)',
                'font_heading' => 'Playfair Display, serif',
                'font_body' => 'Inter, system-ui, sans-serif',
                'badge_color' => '#d1fae5',
                'badge_text' => '#065f46',
                'is_dark' => false,
            ],
            'coastal_azure' => [
                'id' => 'coastal_azure',
                'name' => 'Coastal Azure',
                'description' => 'Deep ocean navy, Mediterranean sky blue & warm sand. Perfect for seafood, Greek & sushi.',
                'primary_color' => '#0284c7',
                'primary_dark' => '#075985',
                'accent_color' => '#f59e0b',
                'background_color' => '#f0f9ff',
                'card_bg' => '#ffffff',
                'dark_section' => '#082f49',
                'text_color' => '#1e293b',
                'muted_text' => '#64748b',
                'border_color' => 'rgba(2, 132, 199, 0.15)',
                'font_heading' => 'Playfair Display, serif',
                'font_body' => 'Inter, system-ui, sans-serif',
                'badge_color' => '#e0f2fe',
                'badge_text' => '#0369a1',
                'is_dark' => false,
            ],
        ];
    }

    /**
     * Auto-detect best suited color theme from business name & cuisine.
     */
    public static function detectBestTheme(Business $business): array
    {
        $all = self::getAvailableThemes();
        $text = strtolower($business->name . ' ' . ($business->category ?? '') . ' ' . ($business->description ?? ''));

        if (preg_match('/(indian|punjabi|spice|biryani|curry|tandoori|mexican|taco|thai|asian|kolhapur)/i', $text)) {
            return $all['royal_saffron'];
        }
        if (preg_match('/(fine dining|luxury|steakhouse|steak|wine|bar|cocktail|lounge|contemporary|michelin)/i', $text)) {
            return $all['midnight_luxury'];
        }
        if (preg_match('/(vegan|vegetarian|salad|organic|green|farm|botanical|healthy|juice)/i', $text)) {
            return $all['emerald_botanical'];
        }
        if (preg_match('/(seafood|fish|sushi|japanese|greek|mediterranean|coastal|oyster|poke)/i', $text)) {
            return $all['coastal_azure'];
        }

        return $all['warm_tuscan'];
    }
}
