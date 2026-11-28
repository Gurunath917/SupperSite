<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Business extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'city',
        'category',
        'description',
        'slug',
        'status',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($business) {
            if (empty($business->slug)) {
                $baseSlug = Str::slug($business->name . '-' . $business->city);
                $slug = $baseSlug;
                $counter = 1;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $baseSlug . '-' . $counter++;
                }
                $business->slug = $slug;
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function sources()
    {
        return $this->hasMany(Source::class);
    }

    public function selectedSources()
    {
        return $this->hasMany(Source::class)->where('is_selected', true);
    }

    public function facts()
    {
        return $this->hasMany(Fact::class);
    }

    public function confirmedFacts()
    {
        return $this->hasMany(Fact::class)->where('status', Fact::STATUS_CONFIRMED);
    }

    public function proposedFacts()
    {
        return $this->hasMany(Fact::class)->where('status', Fact::STATUS_PROPOSED);
    }

    public function conflicts()
    {
        return $this->hasMany(FactConflict::class);
    }

    public function openConflicts()
    {
        return $this->hasMany(FactConflict::class)->where('status', FactConflict::STATUS_OPEN);
    }

    public function drafts()
    {
        return $this->hasMany(SiteDraft::class)->latest();
    }

    public function latestDraft()
    {
        return $this->hasOne(SiteDraft::class)->latestOfMany();
    }

    public function publishedSites()
    {
        return $this->hasMany(PublishedSite::class)->latest();
    }

    public function latestPublishedSite()
    {
        return $this->hasOne(PublishedSite::class)->latestOfMany();
    }

    public function galleryImages()
    {
        return $this->sources()
            ->where('type', 'image')
            ->where('status', 'parsed')
            ->whereNotNull('file_path');
    }
}
