<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\PublishedSite;
use App\Services\PublishingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PublishController extends Controller
{
    protected PublishingService $publishingService;

    public function __construct(PublishingService $publishingService)
    {
        $this->publishingService = $publishingService;
    }

    public function publish(Business $business)
    {
        if ($business->user_id !== Auth::id()) {
            abort(403);
        }

        $published = $this->publishingService->publish($business, Auth::user());

        return redirect()->route('businesses.show', $business)->with('success', "Congratulations! Your website has been published to /sites/{$business->slug}");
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
