<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Fact;
use App\Models\FactConflict;
use Illuminate\Support\Collection;

class ConflictResolutionService
{
    /**
     * Normalize a value for comparison to avoid spurious conflicts due to whitespace or formatting.
     */
    public function normalizeValue(string $field, string $value): string
    {
        $value = trim($value);

        switch ($field) {
            case 'phone':
                // Strip all non-numeric characters for comparison (keep last 10 digits)
                $digits = preg_replace('/\D/', '', $value);
                return strlen($digits) >= 10 ? substr($digits, -10) : $digits;

            case 'email':
                return strtolower($value);

            case 'website':
                $val = strtolower($value);
                $val = preg_replace('#^https?://#', '', $val);
                $val = preg_replace('#^www\.#', '', $val);
                return rtrim($val, '/');

            case 'address':
            case 'opening_hours':
            default:
                // Lowercase and collapse multiple spaces
                return strtolower(preg_replace('/\s+/', ' ', $value));
        }
    }

    /**
     * Detect and sync conflicts for all single-value fields of a business.
     */
    public function detectConflicts(Business $business): Collection
    {
        $detected = collect();

        foreach (Fact::SINGLE_VALUE_FIELDS as $field) {
            // Find all active facts for this field (proposed or confirmed, not rejected)
            // belonging to selected sources or owner input
            $activeFacts = Fact::where('business_id', $business->id)
                ->where('field_name', $field)
                ->whereIn('status', [Fact::STATUS_PROPOSED, Fact::STATUS_CONFIRMED])
                ->where(function ($query) {
                    $query->whereNull('source_id')
                        ->orWhereHas('source', function ($sub) {
                            $sub->where('is_selected', true);
                        });
                })
                ->get();

            if ($activeFacts->count() < 2) {
                // If an existing open conflict was resolved by dropping candidates, resolve it
                FactConflict::where('business_id', $business->id)
                    ->where('field_name', $field)
                    ->where('status', FactConflict::STATUS_OPEN)
                    ->update(['status' => FactConflict::STATUS_RESOLVED, 'resolution_notes' => 'Auto-resolved: candidate facts reduced below conflict threshold.']);
                continue;
            }

            // Group facts by normalized value
            $grouped = [];
            foreach ($activeFacts as $fact) {
                $norm = $this->normalizeValue($field, $fact->fact_value);
                if (!empty($norm)) {
                    $grouped[$norm][] = $fact;
                }
            }

            // If more than one distinct normalized value exists, we have a conflict!
            if (count($grouped) > 1) {
                $candidateIds = $activeFacts->pluck('id')->values()->all();

                $conflict = FactConflict::updateOrCreate([
                    'business_id' => $business->id,
                    'field_name' => $field,
                ], [
                    'status' => FactConflict::STATUS_OPEN,
                    'candidate_fact_ids' => $candidateIds,
                    'resolved_fact_id' => null,
                    'resolution_type' => null,
                    'resolution_notes' => 'Conflicting values detected across ' . count($grouped) . ' distinct source claims.',
                ]);

                $detected->push($conflict);
            } else {
                // Values match! No conflict. If one was proposed and one confirmed, we can harmonize.
                FactConflict::where('business_id', $business->id)
                    ->where('field_name', $field)
                    ->where('status', FactConflict::STATUS_OPEN)
                    ->update(['status' => FactConflict::STATUS_RESOLVED, 'resolution_notes' => 'Auto-resolved: all sources agree on value.']);
            }
        }

        return $detected;
    }

    /**
     * Resolve a conflict by explicitly choosing one candidate fact.
     * The selected candidate is confirmed; other conflicting candidates are rejected.
     */
    public function resolveWithCandidate(FactConflict $conflict, int $selectedFactId, ?string $notes = null): Fact
    {
        $chosenFact = Fact::where('business_id', $conflict->business_id)
            ->where('id', $selectedFactId)
            ->firstOrFail();

        // Confirm chosen fact
        $chosenFact->status = Fact::STATUS_CONFIRMED;
        $chosenFact->resolution_notes = $notes ?: 'Owner explicitly confirmed this value during conflict resolution.';
        $chosenFact->save();

        // Reject other candidates in the conflict
        $otherIds = array_diff($conflict->candidate_fact_ids ?? [], [$selectedFactId]);
        if (!empty($otherIds)) {
            Fact::where('business_id', $conflict->business_id)
                ->whereIn('id', $otherIds)
                ->update([
                    'status' => Fact::STATUS_REJECTED,
                    'resolution_notes' => 'Rejected by owner in favor of Fact #' . $selectedFactId,
                ]);
        }

        // Mark conflict resolved
        $conflict->status = FactConflict::STATUS_RESOLVED;
        $conflict->resolved_fact_id = $chosenFact->id;
        $conflict->resolution_type = 'selected_candidate';
        $conflict->resolution_notes = $notes ?: 'Resolved by owner choosing Fact #' . $selectedFactId;
        $conflict->save();

        return $chosenFact;
    }

    /**
     * Resolve a conflict with a manual owner override.
     */
    public function resolveWithOverride(FactConflict $conflict, string $overrideValue, ?string $notes = null): Fact
    {
        $overrideValue = trim($overrideValue);

        // Create new confirmed fact
        $overrideFact = Fact::create([
            'business_id' => $conflict->business_id,
            'source_id' => null, // Owner direct entry
            'field_name' => $conflict->field_name,
            'fact_value' => $overrideValue,
            'evidence_excerpt' => 'Owner supplied override value',
            'confidence_score' => 1.0,
            'status' => Fact::STATUS_CONFIRMED,
            'resolution_notes' => $notes ?: 'Owner provided manual override during conflict resolution.',
        ]);

        // Reject all candidate facts
        if (!empty($conflict->candidate_fact_ids)) {
            Fact::where('business_id', $conflict->business_id)
                ->whereIn('id', $conflict->candidate_fact_ids)
                ->update([
                    'status' => Fact::STATUS_REJECTED,
                    'resolution_notes' => 'Overridden by owner with direct entry #' . $overrideFact->id,
                ]);
        }

        // Mark conflict resolved
        $conflict->status = FactConflict::STATUS_RESOLVED;
        $conflict->resolved_fact_id = $overrideFact->id;
        $conflict->resolution_type = 'owner_override';
        $conflict->resolution_notes = $notes ?: 'Resolved with manual override: ' . $overrideValue;
        $conflict->save();

        return $overrideFact;
    }
}
