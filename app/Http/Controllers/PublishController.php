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
        @set_time_limit(180);
        if ($business->user_id !== Auth::id()) {
            abort(403);
        }

        $published = $this->publishingService->publish($business, Auth::user());

        try {
            if (!app()->environment('testing')) {
                \Illuminate\Support\Facades\Artisan::call('sites:export-static');
                $this->triggerBackgroundAutoDeploy();
            }
        } catch (\Throwable $e) {
            // Non-blocking static sync
        }

        $publicUrl = "https://gurunath917.github.io/SupperSite/sites/{$business->slug}/";
        return redirect()->route('businesses.show', $business)->with('success', "Congratulations! Your website has been published to /sites/{$business->slug}");
    }

    public function unpublish(Business $business)
    {
        @set_time_limit(180);
        if ($business->user_id !== Auth::id()) {
            abort(403);
        }

        $this->publishingService->unpublish($business);

        try {
            if (!app()->environment('testing')) {
                \Illuminate\Support\Facades\Artisan::call('sites:export-static');
                $this->triggerBackgroundAutoDeploy();
            }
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
                if (!app()->environment('testing')) {
                    \Illuminate\Support\Facades\Artisan::call('sites:export-static');
                    $this->triggerBackgroundAutoDeploy();
                }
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

        // If published snapshot exists but the business itself is no longer published (e.g. draft/unpublished), show unpublished page
        if ($published && $published->business && $published->business->status !== 'published') {
            $business = $published->business;
            return response()->view('public.unpublished', compact('business'), 404);
        }

        if (!$published) {
            // Find matching business by exact slug, prefix, or name slug
            $business = Business::where('slug', $slug)
                ->orWhere('slug', 'like', $slug . '-%')
                ->first();

            if (!$business) {
                $allBusinesses = Business::all();
                foreach ($allBusinesses as $b) {
                    if (\Illuminate\Support\Str::slug($b->name) === $slug) {
                        $business = $b;
                        break;
                    }
                }
            }

            if ($business) {
                if ($business->status === 'published' && $business->latestPublishedSite) {
                    $published = $business->latestPublishedSite;
                } else {
                    return response()->view('public.unpublished', compact('business'), 404);
                }
            }
        }

        if (!$published) {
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

    /**
     * Trigger background auto-deployment to GitHub Pages (non-blocking detached process).
     */
    protected function triggerBackgroundAutoDeploy(): void
    {
        try {
            if (app()->environment('testing')) {
                return;
            }

            if (PHP_OS_FAMILY === 'Windows') {
                $script = base_path('auto-deploy-gh-pages.bat');
                if (file_exists($script)) {
                    $cmd = 'powershell -WindowStyle Hidden -Command "Start-Process -WindowStyle Hidden -FilePath cmd.exe -ArgumentList \'/c call \\\"' . addslashes($script) . '\\\"\'"';
                    pclose(popen($cmd, 'r'));
                }
            } else {
                $script = base_path('auto-deploy-gh-pages.sh');
                if (file_exists($script)) {
                    pclose(popen('./auto-deploy-gh-pages.sh > /dev/null 2>&1 &', 'r'));
                }
            }
        } catch (\Throwable $e) {
            // Silently ignore deployment background errors
        }
    }
}
