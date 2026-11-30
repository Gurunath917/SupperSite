<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\SiteDraft;
use App\Models\Source;
use App\Services\FactExtractionService;
use App\Services\SourceIngestionService;
use App\Services\WebsiteGeneratorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EditorController extends Controller
{
    protected WebsiteGeneratorService $generator;
    protected SourceIngestionService $ingestionService;
    protected FactExtractionService $factService;

    public function __construct(
        WebsiteGeneratorService $generator,
        SourceIngestionService $ingestionService,
        FactExtractionService $factService
    ) {
        $this->generator = $generator;
        $this->ingestionService = $ingestionService;
        $this->factService = $factService;
    }

    public function index(Business $business)
    {
        $this->authorizeBusiness($business);

        $draft = $business->latestDraft;
        $verifiedFacts = $this->generator->getVerifiedFactPayload($business);
        $confirmedFactsCount = $business->confirmedFacts()->count();
        $availableThemes = WebsiteGeneratorService::getAvailableThemes();
        $galleryImages = $business->galleryImages()->get();

        return view('editor.index', compact('business', 'draft', 'verifiedFacts', 'confirmedFactsCount', 'availableThemes', 'galleryImages'));
    }

    public function updateTheme(Request $request, Business $business)
    {
        $this->authorizeBusiness($business);

        $draft = $business->latestDraft;
        if (!$draft) {
            $draft = $this->generator->generateFullDraft($business);
        }

        $themeId = $request->input('theme_id');
        $allThemes = WebsiteGeneratorService::getAvailableThemes();

        if (isset($allThemes[$themeId])) {
            $draft->theme_config = $allThemes[$themeId];
            $draft->save();
            return back()->with('success', "Website color theme updated to '{$allThemes[$themeId]['name']}'!");
        }

        return back()->with('error', 'Selected theme is not valid.');
    }

    public function generate(Request $request, Business $business)
    {
        @set_time_limit(120);
        $this->authorizeBusiness($business);

        // Auto-heal: If any confirmed menu items have empty descriptions, refresh them directly from parsed sources
        $needsDescRefresh = $business->facts()
            ->where('field_name', 'menu_item')
            ->get()
            ->contains(function ($f) {
                $dec = json_decode($f->fact_value, true);
                return empty($dec['description']);
            });

        if ($needsDescRefresh) {
            $parsedSources = $business->sources()
                ->where('is_selected', true)
                ->where('status', Source::STATUS_PARSED)
                ->whereNotNull('raw_content')
                ->get();

            foreach ($parsedSources as $src) {
                $this->factService->extractFromSource($src);
            }
        }

        $customNotes = $request->input('notes');
        $draft = $this->generator->generateFullDraft($business, $customNotes);

        return redirect()->route('editor.index', $business)->with('success', "Website draft generated using strictly verified facts!");
    }

    public function updateSection(Request $request, Business $business, string $sectionKey)
    {
        $this->authorizeBusiness($business);

        $draft = $business->latestDraft;
        if (!$draft) {
            return back()->with('error', 'No active draft found to update.');
        }

        $rawJson = $request->input('section_json');
        $decoded = json_decode($rawJson, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return back()->with('error', 'Invalid JSON syntax. Please check formatting before saving.');
        }

        $sections = $draft->sections ?? [];
        $sections[$sectionKey] = $decoded;
        $draft->sections = $sections;
        $draft->save();

        return back()->with('success', "Section '{$sectionKey}' updated successfully.");
    }

    public function regenerateSection(Request $request, Business $business, string $sectionKey)
    {
        @set_time_limit(120);
        $this->authorizeBusiness($business);

        $draft = $business->latestDraft;
        if (!$draft) {
            $draft = $this->generator->generateFullDraft($business);
        }

        $instructions = $request->input('instructions');
        $this->generator->regenerateSection($draft, $sectionKey, $instructions);

        return back()->with('success', "Section '{$sectionKey}' regenerated using verified facts!");
    }

    public function updateHeroBackground(Request $request, Business $business)
    {
        $this->authorizeBusiness($business);

        $draft = $business->latestDraft;
        if (!$draft) {
            $draft = $this->generator->generateFullDraft($business);
        }

        $imgUrl = null;

        if ($request->boolean('remove_background')) {
            $imgUrl = null;
        } elseif ($request->hasFile('background_file')) {
            $request->validate([
                'background_file' => 'required|file|image|max:12288',
            ]);
            $source = $this->ingestionService->handleFileUpload($business, $request->file('background_file'));
            $imgUrl = $source->public_url;
        } elseif ($request->filled('background_url')) {
            $imgUrl = $request->input('background_url');
        } else {
            return back()->with('error', 'Please choose or upload an image file.');
        }

        $sections = $draft->sections ?? [];
        $sections['hero']['background_image'] = $imgUrl;
        $sections['hero']['hero_image'] = $imgUrl;
        $draft->sections = $sections;
        $draft->save();

        $msg = $imgUrl
            ? 'Hero background image updated successfully!'
            : 'Hero background image removed. Using color theme gradient.';

        return back()->with('success', $msg);
    }

    public function updateDishPhoto(Request $request, Business $business)
    {
        $this->authorizeBusiness($business);

        $draft = $business->latestDraft;
        if (!$draft) {
            $draft = $this->generator->generateFullDraft($business);
        }

        $request->validate([
            'category_idx' => 'required|integer',
            'dish_idx' => 'required|integer',
            'dish_file' => 'nullable|file|image|max:12288',
            'dish_url' => 'nullable|string',
            'remove' => 'nullable|boolean',
        ]);

        $catIdx = $request->integer('category_idx');
        $dishIdx = $request->integer('dish_idx');
        $sections = $draft->sections ?? [];

        if (!isset($sections['menu']['categories'][$catIdx]['items'][$dishIdx])) {
            return back()->with('error', 'Selected dish item could not be found.');
        }

        $dishName = $sections['menu']['categories'][$catIdx]['items'][$dishIdx]['name'] ?? 'Dish';

        if ($request->boolean('remove')) {
            $sections['menu']['categories'][$catIdx]['items'][$dishIdx]['image'] = null;
            $draft->sections = $sections;
            $draft->save();
            return back()->with('success', "Photo removed for '{$dishName}'.");
        }

        $imgUrl = null;
        if ($request->hasFile('dish_file')) {
            $source = $this->ingestionService->handleFileUpload($business, $request->file('dish_file'));
            $imgUrl = $source->public_url;
        } elseif ($request->filled('dish_url')) {
            $imgUrl = $request->input('dish_url');
        } else {
            return back()->with('error', 'Please choose or upload a dish photo.');
        }

        $sections['menu']['categories'][$catIdx]['items'][$dishIdx]['image'] = $imgUrl;
        $draft->sections = $sections;
        $draft->save();

        return back()->with('success', "Photo successfully updated for '{$dishName}'!");
    }

    public function autoAssignDishPhotos(Business $business)
    {
        $this->authorizeBusiness($business);

        $draft = $business->latestDraft;
        if (!$draft) {
            $draft = $this->generator->generateFullDraft($business);
        }

        $galleryImages = $business->galleryImages()->get()->map(function ($img) {
            return ['url' => $img->public_url];
        })->toArray();

        if (empty($galleryImages)) {
            return back()->with('info', 'No photos found in sources. Upload food photos in Sources Hub first!');
        }

        $draft->sections = $this->generator->attachGalleryImagesToMenu($draft->sections, $galleryImages);
        $draft->save();

        return back()->with('success', 'Uploaded photos automatically assigned to menu items!');
    }

    public function addGalleryPhoto(Request $request, Business $business)
    {
        $this->authorizeBusiness($business);

        $draft = $business->latestDraft;
        if (!$draft) {
            $draft = $this->generator->generateFullDraft($business);
        }

        $request->validate([
            'image_file' => 'nullable|file|image|max:12288',
            'image_url' => 'nullable|string',
            'caption' => 'nullable|string|max:255',
        ]);

        $imgUrl = null;
        $caption = $request->input('caption');

        if ($request->hasFile('image_file')) {
            $source = $this->ingestionService->handleFileUpload($business, $request->file('image_file'));
            $imgUrl = $source->public_url;
            if (empty($caption)) {
                $caption = $source->title ?: $business->name;
            }
        } elseif ($request->filled('image_url')) {
            $imgUrl = $request->input('image_url');
            if (empty($caption)) {
                $caption = $business->name;
            }
        } else {
            return back()->with('error', 'Please choose an existing photo or upload an image file.');
        }

        $sections = $draft->sections ?? [];
        $galleryImages = $sections['gallery']['images'] ?? [];

        // Check if image already exists in gallery to prevent duplicates
        $alreadyExists = false;
        foreach ($galleryImages as $existing) {
            if (($existing['url'] ?? '') === $imgUrl) {
                $alreadyExists = true;
                break;
            }
        }

        if (!$alreadyExists) {
            $galleryImages[] = [
                'id' => null,
                'url' => $imgUrl,
                'caption' => $caption,
            ];
            $sections['gallery']['images'] = $galleryImages;

            // If hero background was empty, also set this as hero background
            if (empty($sections['hero']['background_image'])) {
                $sections['hero']['background_image'] = $imgUrl;
                $sections['hero']['hero_image'] = $imgUrl;
            }

            $draft->sections = $sections;
            $draft->save();

            return back()->with('success', 'Photo successfully added to website gallery!');
        }

        return back()->with('info', 'This photo is already in your gallery.');
    }

    public function deleteGalleryPhoto(Request $request, Business $business)
    {
        $this->authorizeBusiness($business);

        $draft = $business->latestDraft;
        if (!$draft) {
            return back()->with('error', 'No active draft found.');
        }

        $request->validate([
            'image_idx' => 'required|integer',
        ]);

        $idx = $request->integer('image_idx');
        $sections = $draft->sections ?? [];
        $galleryImages = $sections['gallery']['images'] ?? [];

        if (!isset($galleryImages[$idx])) {
            return back()->with('error', 'Selected gallery photo was not found.');
        }

        $removedTitle = $galleryImages[$idx]['caption'] ?? 'Photo';
        array_splice($galleryImages, $idx, 1);
        $sections['gallery']['images'] = array_values($galleryImages);

        $draft->sections = $sections;
        $draft->save();

        return back()->with('success', "Photo '{$removedTitle}' removed from gallery.");
    }

    public function updateGalleryPhoto(Request $request, Business $business)
    {
        $this->authorizeBusiness($business);

        $draft = $business->latestDraft;
        if (!$draft) {
            return back()->with('error', 'No active draft found.');
        }

        $request->validate([
            'image_idx' => 'required|integer',
            'caption' => 'nullable|string|max:255',
            'image_file' => 'nullable|file|image|max:12288',
        ]);

        $idx = $request->integer('image_idx');
        $sections = $draft->sections ?? [];
        $galleryImages = $sections['gallery']['images'] ?? [];

        if (!isset($galleryImages[$idx])) {
            return back()->with('error', 'Selected gallery photo was not found.');
        }

        if ($request->hasFile('image_file')) {
            $source = $this->ingestionService->handleFileUpload($business, $request->file('image_file'));
            $galleryImages[$idx]['url'] = $source->public_url;
        }

        if ($request->has('caption')) {
            $galleryImages[$idx]['caption'] = $request->input('caption') ?: $business->name;
        }

        $sections['gallery']['images'] = $galleryImages;
        $draft->sections = $sections;
        $draft->save();

        return back()->with('success', 'Gallery photo caption updated successfully!');
    }

    public function preview(Business $business)
    {
        $this->authorizeBusiness($business);

        $draft = $business->latestDraft;
        if (!$draft || empty($draft->sections)) {
            $draft = $this->generator->generateFullDraft($business);
        }

        $sections = $draft->sections;
        $theme = $draft->theme_config;
        $verifiedFacts = $this->generator->getVerifiedFactPayload($business);
        $isPreview = true;

        return view('public.site', compact('business', 'sections', 'theme', 'verifiedFacts', 'isPreview'));
    }

    protected function authorizeBusiness(Business $business): void
    {
        if ($business->user_id !== Auth::id()) {
            abort(403);
        }
    }
}
