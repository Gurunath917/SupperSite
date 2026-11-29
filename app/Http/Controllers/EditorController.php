<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\SiteDraft;
use App\Services\WebsiteGeneratorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EditorController extends Controller
{
    protected WebsiteGeneratorService $generator;

    public function __construct(WebsiteGeneratorService $generator)
    {
        $this->generator = $generator;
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
        $this->authorizeBusiness($business);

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
        $this->authorizeBusiness($business);

        $draft = $business->latestDraft;
        if (!$draft) {
            $draft = $this->generator->generateFullDraft($business);
        }

        $instructions = $request->input('instructions');
        $this->generator->regenerateSection($draft, $sectionKey, $instructions);

        return back()->with('success', "Section '{$sectionKey}' regenerated using verified facts!");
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
        $isPreview = true;

        return view('public.site', compact('business', 'sections', 'theme', 'isPreview'));
    }

    protected function authorizeBusiness(Business $business): void
    {
        if ($business->user_id !== Auth::id()) {
            abort(403);
        }
    }
}
