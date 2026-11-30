<?php

namespace App\Services;

use App\Models\Business;
use App\Models\PublishedSite;
use App\Models\User;
use Illuminate\Support\Str;
use Exception;

class PublishingService
{
    protected WebsiteGeneratorService $generator;

    public function __construct(WebsiteGeneratorService $generator)
    {
        $this->generator = $generator;
    }

    /**
     * Snapshot the current draft into an immutable published site.
     * Future edits to draft do NOT change the published site until republished.
     */
    public function publish(Business $business, User $user): PublishedSite
    {
        $draft = $business->drafts()->first();
        if (!$draft || empty($draft->sections)) {
            // Auto-generate draft if not yet generated
            $draft = $this->generator->generateFullDraft($business);
        }

        $verified = $this->generator->getVerifiedFactPayload($business);
        $latestPub = $business->latestPublishedSite;
        $version = $latestPub ? ($latestPub->version + 1) : 1;

        $snapshotData = [
            'business' => [
                'id' => $business->id,
                'name' => $business->name,
                'city' => $business->city,
                'category' => $business->category,
                'slug' => $business->slug,
            ],
            'sections' => $draft->sections,
            'theme_config' => $draft->theme_config,
            'verified_facts' => $verified,
            'version' => $version,
            'published_at' => now()->toIso8601String(),
        ];

        $published = PublishedSite::updateOrCreate(
            [
                'business_id' => $business->id,
                'slug' => $business->slug,
            ],
            [
                'snapshot_data' => $snapshotData,
                'published_at' => now(),
                'published_by' => $user->id,
                'version' => $version,
            ]
        );

        $business->status = 'published';
        $business->save();

        return $published;
    }

    /**
     * Unpublish a website: remove published snapshot and set business status back to draft.
     */
    public function unpublish(Business $business): void
    {
        PublishedSite::where('business_id', $business->id)->delete();
        $business->status = 'draft';
        $business->save();
    }

    /**
     * Update the public URL slug of a business and its published site snapshot.
     */
    public function updateSlug(Business $business, string $newSlug): string
    {
        $cleanSlug = Str::slug($newSlug);
        if (empty($cleanSlug)) {
            throw new \InvalidArgumentException('The URL slug cannot be empty.');
        }

        $exists = Business::where('slug', $cleanSlug)->where('id', '!=', $business->id)->exists();
        if ($exists) {
            throw new \InvalidArgumentException("The URL slug '{$cleanSlug}' is already taken by another business. Please choose another.");
        }

        $business->slug = $cleanSlug;
        $business->save();

        // If site is published, update the slug on published_sites record as well
        $published = PublishedSite::where('business_id', $business->id)->first();
        if ($published) {
            $published->slug = $cleanSlug;
            $snapshot = $published->snapshot_data;
            if (is_array($snapshot) && isset($snapshot['business'])) {
                $snapshot['business']['slug'] = $cleanSlug;
                $published->snapshot_data = $snapshot;
            }
            $published->save();
        }

        return $cleanSlug;
    }
}
