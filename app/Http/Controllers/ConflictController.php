<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\FactConflict;
use App\Services\ConflictResolutionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ConflictController extends Controller
{
    protected ConflictResolutionService $conflictService;

    public function __construct(ConflictResolutionService $conflictService)
    {
        $this->conflictService = $conflictService;
    }

    public function index(Business $business)
    {
        $this->authorizeBusiness($business);

        // Run fresh conflict scan
        $this->conflictService->detectConflicts($business);

        $openConflicts = $business->conflicts()
            ->where('status', FactConflict::STATUS_OPEN)
            ->with(['resolvedFact'])
            ->get();

        $resolvedConflicts = $business->conflicts()
            ->where('status', FactConflict::STATUS_RESOLVED)
            ->with(['resolvedFact'])
            ->latest()
            ->get();

        return view('conflicts.index', compact('business', 'openConflicts', 'resolvedConflicts'));
    }

    public function resolveCandidate(Request $request, FactConflict $conflict)
    {
        $this->authorizeBusiness($conflict->business);

        $validated = $request->validate([
            'selected_fact_id' => 'required|integer|exists:facts,id',
            'notes' => 'nullable|string|max:500',
        ]);

        $resolvedFact = $this->conflictService->resolveWithCandidate(
            $conflict,
            (int) $validated['selected_fact_id'],
            $validated['notes'] ?? null
        );

        return back()->with('success', "Conflict for '{$conflict->field_name}' resolved! Selected fact confirmed; other candidates rejected.");
    }

    public function resolveOverride(Request $request, FactConflict $conflict)
    {
        $this->authorizeBusiness($conflict->business);

        $validated = $request->validate([
            'override_value' => 'required|string|max:1000',
            'notes' => 'nullable|string|max:500',
        ]);

        $resolvedFact = $this->conflictService->resolveWithOverride(
            $conflict,
            $validated['override_value'],
            $validated['notes'] ?? null
        );

        return back()->with('success', "Conflict for '{$conflict->field_name}' resolved with your override value.");
    }

    protected function authorizeBusiness(Business $business): void
    {
        if ($business->user_id !== Auth::id()) {
            abort(403);
        }
    }
}
