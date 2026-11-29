<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Fact;
use App\Services\ConflictResolutionService;
use App\Services\FactExtractionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FactController extends Controller
{
    protected FactExtractionService $factService;
    protected ConflictResolutionService $conflictService;

    public function __construct(
        FactExtractionService $factService,
        ConflictResolutionService $conflictService
    ) {
        $this->factService = $factService;
        $this->conflictService = $conflictService;
    }

    public function index(Business $business)
    {
        $this->authorizeBusiness($business);

        $confirmedFacts = $business->confirmedFacts()->with('source')->latest()->get();
        $proposedFacts = $business->proposedFacts()->with('source')->latest()->get();
        $rejectedFacts = $business->facts()->where('status', Fact::STATUS_REJECTED)->with('source')->latest()->get();
        $openConflicts = $business->openConflicts()->get();
        $galleryImages = $business->galleryImages()->get();

        return view('facts.index', compact('business', 'confirmedFacts', 'proposedFacts', 'rejectedFacts', 'openConflicts', 'galleryImages'));
    }

    public function extractAll(Business $business)
    {
        $this->authorizeBusiness($business);

        $selectedSources = $business->selectedSources()->where('status', '!=', 'failed')->get();

        if ($selectedSources->isEmpty()) {
            return back()->with('warning', 'Please select at least one matching source before extracting facts.');
        }

        $totalExtracted = 0;
        foreach ($selectedSources as $source) {
            $extracted = $this->factService->extractFromSource($source);
            $totalExtracted += count($extracted);
        }

        // Run conflict detection
        $conflicts = $this->conflictService->detectConflicts($business);

        $msg = "Fact extraction completed! {$totalExtracted} candidate facts extracted.";
        if ($conflicts->isNotEmpty()) {
            $msg .= " " . $conflicts->count() . " open conflict(s) detected that require your resolution.";
        }

        return redirect()->route('facts.index', $business)->with('success', $msg);
    }

    public function confirm(Fact $fact)
    {
        $this->authorizeBusiness($fact->business);

        $fact->status = Fact::STATUS_CONFIRMED;
        $fact->resolution_notes = 'Confirmed by business owner';
        $fact->save();

        // Refresh conflicts
        $this->conflictService->detectConflicts($fact->business);

        return back()->with('success', "Fact for '{$fact->field_name}' marked confirmed!");
    }

    public function reject(Fact $fact)
    {
        $this->authorizeBusiness($fact->business);

        $fact->status = Fact::STATUS_REJECTED;
        $fact->resolution_notes = 'Rejected by business owner';
        $fact->save();

        // Refresh conflicts
        $this->conflictService->detectConflicts($fact->business);

        return back()->with('info', "Fact for '{$fact->field_name}' rejected.");
    }

    public function storeManual(Request $request, Business $business)
    {
        $this->authorizeBusiness($business);

        $validated = $request->validate([
            'field_name' => 'required|string|max:50',
            'fact_value' => 'required|string|max:2000',
            'evidence_excerpt' => 'nullable|string|max:500',
        ]);

        $fact = Fact::create([
            'business_id' => $business->id,
            'source_id' => null, // Manual owner entry
            'field_name' => $validated['field_name'],
            'fact_value' => $validated['fact_value'],
            'evidence_excerpt' => $validated['evidence_excerpt'] ?: 'Direct entry confirmed by owner',
            'confidence_score' => 1.0,
            'status' => Fact::STATUS_CONFIRMED, // Owner entered = confirmed!
            'resolution_notes' => 'Owner manual addition',
        ]);

        $this->conflictService->detectConflicts($business);

        return back()->with('success', "Added confirmed fact for '{$fact->field_name}'.");
    }

    protected function authorizeBusiness(Business $business): void
    {
        if ($business->user_id !== Auth::id()) {
            abort(403);
        }
    }
}
