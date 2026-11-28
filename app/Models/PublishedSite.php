<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PublishedSite extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'slug',
        'snapshot_data',
        'published_at',
        'published_by',
        'version',
    ];

    protected $casts = [
        'snapshot_data' => 'array',
        'published_at' => 'datetime',
        'version' => 'integer',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function publisher()
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}
