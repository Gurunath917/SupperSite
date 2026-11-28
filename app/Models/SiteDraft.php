<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SiteDraft extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'sections',
        'theme_config',
        'version',
    ];

    protected $casts = [
        'sections' => 'array',
        'theme_config' => 'array',
        'version' => 'integer',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }
}
