<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FactConflict extends Model
{
    use HasFactory;

    public const STATUS_OPEN = 'open';
    public const STATUS_RESOLVED = 'resolved';
    public const STATUS_IGNORED = 'ignored';

    protected $fillable = [
        'business_id',
        'field_name',
        'status',
        'candidate_fact_ids',
        'resolved_fact_id',
        'resolution_type',
        'resolution_notes',
    ];

    protected $casts = [
        'candidate_fact_ids' => 'array',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function resolvedFact()
    {
        return $this->belongsTo(Fact::class, 'resolved_fact_id');
    }

    public function getCandidateFactsAttribute()
    {
        if (empty($this->candidate_fact_ids)) {
            return collect();
        }
        return Fact::with('source')->whereIn('id', $this->candidate_fact_ids)->get();
    }
}
