<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\PublishedSite;
use App\Services\PublishingService;
use App\Services\WebsiteGeneratorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class PublishController extends Controller
{
    protected PublishingService $publishingService;
    protected WebsiteGeneratorService $generator;

    public function __construct(PublishingService $publishingService, WebsiteGeneratorService $generator)
    {
        $this->publishingService = $publishingService;
        $this->generator = $generator;
    }

    public function publish(Business $business)
    {
        if ($business->user_id !== Auth::id()) {
            abort(403);
        }

        $published = $this->publishingService->publish($business, Auth::user());

        try {
            \Illuminate\Support\Facades\Artisan::call('sites:export-static');
        } catch (\Throwable $e) {
            // Non-blocking static sync
        }

        return redirect()->route('businesses.show', $business)->with('success', "Congratulations! Your website has been published to /sites/{$business->slug}");
    }

    public function unpublish(Business $business)
    {
        if ($business->user_id !== Auth::id()) {
            abort(403);
        }

        $this->publishingService->unpublish($business);

        try {
            \Illuminate\Support\Facades\Artisan::call('sites:export-static');
        } catch (\Throwable $e) {
        }

        return back()->with('info', "Website '/sites/{$business->slug}' has been unpublished. It is no longer publicly viewable.");
    }

    public function updateSlug(Request $request, Business $business)
    {
        if ($business->user_id !== Auth::id()) {
            abort(403);
        }

        $request->validate([
            'slug' => 'required|string|min:2|max:80|regex:/^[a-zA-Z0-9\-_]+$/',
        ], [
            'slug.regex' => 'The URL slug may only contain letters, numbers, hyphens, and underscores.',
        ]);

        try {
            $newSlug = $this->publishingService->updateSlug($business, $request->input('slug'));
            try {
                \Illuminate\Support\Facades\Artisan::call('sites:export-static');
            } catch (\Throwable $e) {
            }
            return back()->with('success', "Website URL slug successfully updated to /sites/{$newSlug}");
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function export(Business $business)
    {
        if ($business->user_id !== Auth::id()) {
            abort(403);
        }

        $published = $business->latestPublishedSite;
        if ($published) {
            $snapshot = $published->snapshot_data;
            $businessData = $snapshot['business'] ?? [];
            $sections = $snapshot['sections'] ?? [];
            $theme = $snapshot['theme_config'] ?? [];
            $verifiedFacts = $snapshot['verified_facts'] ?? [];
            $publishedAt = $published->published_at;
            $isPreview = false;
            $html = view('public.site', compact('published', 'businessData', 'sections', 'theme', 'verifiedFacts', 'publishedAt', 'isPreview'))->render();
        } else {
            $draft = $business->latestDraft;
            if (!$draft || empty($draft->sections)) {
                $draft = $this->generator->generateFullDraft($business);
            }
            $sections = $draft->sections;
            $theme = $draft->theme_config;
            $verifiedFacts = $this->generator->getVerifiedFactPayload($business);
            $isPreview = false;
            $html = view('public.site', compact('business', 'sections', 'theme', 'verifiedFacts', 'isPreview'))->render();
        }

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $business->slug . '-website.html"',
        ]);
    }

    /**
     * Public route: /sites/{slug}
     * Renders the immutable snapshot. Later edits to draft do NOT change this until republished.
     */
    public function showPublicSite(string $slug)
    {
        $published = PublishedSite::where('slug', $slug)->latest()->first();

        if (!$published) {
            // Check if business exists with this slug but is unpublished
            $business = Business::where('slug', $slug)->first();
            if ($business) {
                return response()->view('public.unpublished', compact('business'), 404);
            }
            abort(404, 'Website not found.');
        }

        $snapshot = $published->snapshot_data;
        $businessData = $snapshot['business'] ?? [];
        $sections = $snapshot['sections'] ?? [];
        $theme = $snapshot['theme_config'] ?? [];
        $verifiedFacts = $snapshot['verified_facts'] ?? [];
        $publishedAt = $published->published_at;
        $isPreview = false;

        return view('public.site', compact('published', 'businessData', 'sections', 'theme', 'verifiedFacts', 'publishedAt', 'isPreview'));
    }
}
