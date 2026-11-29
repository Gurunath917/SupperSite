<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Fact extends Model
{
    use HasFactory;

    public const STATUS_PROPOSED = 'proposed';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_REJECTED = 'rejected';

    // Single-value fields where conflicts are explicitly tracked
    public const SINGLE_VALUE_FIELDS = [
        'phone',
        'address',
        'email',
        'website',
        'opening_hours',
    ];

    protected $fillable = [
        'business_id',
        'source_id',
        'field_name',
        'fact_value',
        'evidence_excerpt',
        'confidence_score',
        'status',
        'resolution_notes',
    ];

    protected $casts = [
        'confidence_score' => 'float',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function source()
    {
        return $this->belongsTo(Source::class);
    }

    public function isSingleValue(): bool
    {
        return in_array($this->field_name, self::SINGLE_VALUE_FIELDS);
    }

    public function getFormattedValueAttribute(): string
    {
        $decoded = json_decode($this->fact_value, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            if (isset($decoded['name'])) {
                $val = html_entity_decode($decoded['name'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (!empty($decoded['price'])) {
                    $val .= ' - ' . html_entity_decode($decoded['price'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                }
                if (!empty($decoded['description'])) {
                    $desc = html_entity_decode($decoded['description'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    $val .= ' (' . (strlen($desc) > 80 ? substr($desc, 0, 77) . '...' : $desc) . ')';
                }
                return $val;
            }
            return json_encode($decoded, JSON_PRETTY_PRINT);
        }
        return (string) $this->fact_value;
    }
}
