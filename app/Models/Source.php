<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Source extends Model
{
    use HasFactory;

    public const TYPE_TAVILY = 'tavily_search';
    public const TYPE_URL = 'url';
    public const TYPE_PDF = 'pdf';
    public const TYPE_IMAGE = 'image';
    public const TYPE_MANUAL = 'manual';

    public const STATUS_CANDIDATE = 'candidate';
    public const STATUS_SELECTED = 'selected';
    public const STATUS_PARSED = 'parsed';
    public const STATUS_FAILED = 'failed';
    public const STATUS_UNAVAILABLE = 'unavailable';

    protected $fillable = [
        'business_id',
        'type',
        'title',
        'url',
        'is_selected',
        'status',
        'failure_reason',
        'raw_content',
        'file_path',
        'file_binary',
        'file_mime',
        'file_size',
    ];

    protected $casts = [
        'is_selected' => 'boolean',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function facts()
    {
        return $this->hasMany(Fact::class);
    }

    public function getStorageUrlAttribute(): ?string
    {
        if ($this->file_path) {
            return Storage::disk('public')->url($this->file_path);
        }
        return null;
    }

    public function getPublicUrlAttribute(): ?string
    {
        return $this->storage_url;
    }

    public function isImage(): bool
    {
        return $this->type === self::TYPE_IMAGE || (
            $this->file_mime && str_starts_with($this->file_mime, 'image/')
        );
    }
}
