<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Services\FactExtractionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BusinessController extends Controller
{
    protected FactExtractionService $factService;

    public function __construct(FactExtractionService $factService)
    {
        $this->factService = $factService;
    }

    public function index()
    {
        @set_time_limit(60);
        $businesses = Auth::user()->businesses()->withCount(['sources', 'confirmedFacts', 'openConflicts'])->latest()->get();
        return view('businesses.index', compact('businesses'));
    }

    public function create()
    {
        return view('businesses.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'category' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
        ]);

        $business = Auth::user()->businesses()->create($validated);

        // Seed owner confirmed facts immediately
        $this->factService->seedOwnerConfirmedFacts($business);

        return redirect()->route('businesses.show', $business)->with('success', "Business '{$business->name}' created! Add your sources or search candidate web pages below.");
    }

    public function show(Business $business)
    {
        $this->authorizeBusiness($business);

        $business->load([
            'sources' => fn($q) => $q->latest(),
            'facts' => fn($q) => $q->latest(),
            'conflicts' => fn($q) => $q->where('status', 'open'),
            'latestDraft',
            'latestPublishedSite',
        ]);

        return view('businesses.show', compact('business'));
    }

    public function destroy(Business $business)
    {
        $this->authorizeBusiness($business);
        $name = $business->name;
        $business->delete();

        try {
            if (!app()->environment('testing')) {
                \Illuminate\Support\Facades\Artisan::call('sites:export-static');
            }
        } catch (\Throwable $e) {
        }

        return redirect()->route('dashboard')->with('info', "Business '{$name}' was deleted.");
    }

    protected function authorizeBusiness(Business $business): void
    {
        if ($business->user_id !== Auth::id()) {
            abort(403, 'Unauthorized access to this business.');
        }
    }
}
