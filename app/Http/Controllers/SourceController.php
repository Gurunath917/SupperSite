<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Source;
use App\Services\ConflictResolutionService;
use App\Services\FactExtractionService;
use App\Services\SourceIngestionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SourceController extends Controller
{
    protected SourceIngestionService $ingestionService;
    protected FactExtractionService $factService;
    protected ConflictResolutionService $conflictService;

    public function __construct(
        SourceIngestionService $ingestionService,
        FactExtractionService $factService,
        ConflictResolutionService $conflictService
    ) {
        $this->ingestionService = $ingestionService;
        $this->factService = $factService;
        $this->conflictService = $conflictService;
    }

    public function searchTavily(Business $business)
    {
        $this->authorizeBusiness($business);

        $result = $this->ingestionService->fetchTavilyCandidates($business);

        if ($result['count'] > 0) {
            return back()->with('success', $result['message']);
        }

        return back()->with('info', $result['message']);
    }

    public function storeUrl(Request $request, Business $business)
    {
        $this->authorizeBusiness($business);

        $validated = $request->validate([
            'url' => 'required|string|url|max:2000',
        ]);

        $source = $this->ingestionService->addUrlSource($business, $validated['url']);

        if ($source->status === Source::STATUS_UNAVAILABLE) {
            return back()->with('warning', $source->failure_reason);
        }

        if ($source->status === Source::STATUS_FAILED) {
            return back()->with('error', $source->failure_reason);
        }

        // Auto-extract facts if parsed successfully
        if ($source->status === Source::STATUS_PARSED) {
            $this->factService->extractFromSource($source);
            $this->conflictService->detectConflicts($business);
        }

        return back()->with('success', "Source URL added and parsed successfully! Proposed facts extracted.");
    }

    public function uploadFile(Request $request, Business $business)
    {
        $this->authorizeBusiness($business);

        $maxMb = config('services.upload.max_mb', 12);
        $maxKb = $maxMb * 1024;

        $validated = $request->validate([
            'file' => "required|file|max:{$maxKb}|mimes:pdf,jpg,jpeg,png,webp,txt",
        ]);

        $source = $this->ingestionService->handleFileUpload($business, $validated['file']);

        if ($source->status === Source::STATUS_FAILED) {
            return back()->with('error', "Upload processed with error: " . $source->failure_reason);
        }

        // Extract facts if PDF or text document
        if ($source->type === Source::TYPE_PDF || $source->type === Source::TYPE_MANUAL) {
            $this->factService->extractFromSource($source);
            $this->conflictService->detectConflicts($business);
        }

        // Auto-sync uploaded photo into active website draft if one exists
        if ($source->isImage() && $source->file_path) {
            $this->syncImageToDraft($business, $source);
        }

        $typeLabel = $source->isImage() ? 'Photo / Image' : 'Document';
        return back()->with('success', "{$typeLabel} '{$source->title}' uploaded, stored in website gallery, and synced!");
    }

    protected function syncImageToDraft(Business $business, Source $source): void
    {
        $draft = $business->latestDraft;
        if (!$draft || empty($draft->sections)) {
            return;
        }

        $sections = $draft->sections;
        $imgUrl = $source->public_url ?: $source->storage_url;

        // 1. Add to Gallery if not already present
        $galleryImages = $sections['gallery']['images'] ?? [];
        $existingUrls = array_column($galleryImages, 'url');
        if (!in_array($imgUrl, $existingUrls)) {
            $galleryImages[] = [
                'url' => $imgUrl,
                'caption' => $source->title ?: $business->name,
            ];
            $sections['gallery']['images'] = $galleryImages;
        }

        // 2. If Hero background is not yet set, set it to this newly uploaded photo
        if (empty($sections['hero']['background_image'])) {
            $sections['hero']['background_image'] = $imgUrl;
        }
        if (empty($sections['hero']['hero_image'])) {
            $sections['hero']['hero_image'] = $imgUrl;
        }

        // 3. Distribute to any dishes lacking an image
        if (!empty($sections['menu']['categories'])) {
            $allImages = $business->galleryImages()->get()->map(function ($img) {
                return ['url' => $img->public_url ?: $img->storage_url];
            })->toArray();
            $sections = app(\App\Services\WebsiteGeneratorService::class)->attachGalleryImagesToMenu($sections, $allImages);
        }

        $draft->sections = $sections;
        $draft->save();
    }

    public function toggleSelection(Request $request, Source $source)
    {
        $this->authorizeBusiness($source->business);

        $isSelected = $request->boolean('is_selected');
        $this->ingestionService->selectSource($source, $isSelected);

        // When a source is selected, extract facts and run conflict detection
        if ($isSelected && $source->status === Source::STATUS_PARSED) {
            $this->factService->extractFromSource($source);
            $this->conflictService->detectConflicts($source->business);
        }

        $action = $isSelected ? 'selected' : 'unselected';
        return back()->with('success', "Source '{$source->title}' {$action}.");
    }

    public function destroy(Source $source)
    {
        $this->authorizeBusiness($source->business);

        $business = $source->business;
        $title = $source->title;
        $imgUrl = $source->public_url ?: $source->storage_url;
        $source->delete();

        // Refresh conflicts
        $this->conflictService->detectConflicts($business);

        // Clean up from draft gallery and hero if present
        $draft = $business->latestDraft;
        if ($draft && !empty($draft->sections)) {
            $sections = $draft->sections;
            if (!empty($sections['gallery']['images']) && $imgUrl) {
                $sections['gallery']['images'] = array_values(array_filter($sections['gallery']['images'], function ($item) use ($imgUrl) {
                    return ($item['url'] ?? '') !== $imgUrl;
                }));
            }
            if (!empty($sections['hero']['background_image']) && $sections['hero']['background_image'] === $imgUrl) {
                $sections['hero']['background_image'] = null;
                $sections['hero']['hero_image'] = null;
            }
            $draft->sections = $sections;
            $draft->save();
        }

        return back()->with('info', "Source '{$title}' removed.");
    }

    protected function authorizeBusiness(Business $business): void
    {
        if ($business->user_id !== Auth::id()) {
            abort(403);
        }
    }
}
