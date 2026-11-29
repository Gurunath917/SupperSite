<?php

namespace App\Services;

use App\Models\Business;
use App\Models\PublishedSite;
use App\Models\User;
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
}
