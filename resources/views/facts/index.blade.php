@extends('layouts.app')

@section('title', 'Fact Verification - ' . $business->name)

@section('content')
<div class="space-y-8">

    <!-- Header Navigation -->
    <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('businesses.show', $business) }}" class="hover:underline">{{ $business->name }}</a>
                <span>&rsaquo;</span>
                <span class="font-semibold text-slate-800">Fact Verification Hub</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 font-serif-display">Verified Facts & Proposed Claims</h1>
            <p class="text-xs text-slate-500 mt-1">
                <strong class="text-slate-700">Golden Rule:</strong> Only confirmed facts enter the website generator. Scraped facts remain proposed until approved.
            </p>
        </div>

        <div class="flex items-center space-x-3">
            @if ($openConflicts->count() > 0)
                <a href="{{ route('conflicts.index', $business) }}"
                   class="inline-flex items-center px-4 py-2.5 rounded-xl text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white shadow-sm transition animate-pulse">
                    ⚠️ Resolve {{ $openConflicts->count() }} Open Conflict(s) &rarr;
                </a>
            @else
                <a href="{{ route('editor.index', $business) }}"
                   class="inline-flex items-center px-5 py-2.5 rounded-xl text-xs font-bold bg-amber-600 hover:bg-amber-700 text-white shadow-sm transition">
                    Proceed to Website Editor &rarr;
                </a>
            @endif
        </div>
    </div>

    @if ($openConflicts->count() > 0)
        <div class="rounded-2xl bg-rose-50 border border-rose-200 p-5 flex items-start justify-between text-rose-900">
            <div class="flex items-start space-x-3">
                <span class="text-2xl">⚠️</span>
                <div class="space-y-1">
                    <h3 class="font-bold text-sm">Disagreements Detected Among Sources</h3>
                    <p class="text-xs text-rose-700">
                        {{ $openConflicts->count() }} single-value field(s) ({{ $openConflicts->pluck('field_name')->join(', ') }}) have conflicting values across your sources.
                    </p>
                </div>
            </div>
            <a href="{{ route('conflicts.index', $business) }}" class="px-4 py-2 rounded-xl bg-rose-600 text-white text-xs font-bold hover:bg-rose-700 transition">
                Open Conflict Center &rarr;
            </a>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

        <!-- Column 1 & 2: Proposed Facts (Awaiting Approval) -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 font-serif-display">Proposed Facts Awaiting Approval</h2>
                        <p class="text-xs text-slate-500">Extracted from selected sources with evidence excerpts</p>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                        {{ $proposedFacts->count() }} Proposed
                    </span>
                </div>

                @if ($proposedFacts->isEmpty())
                    <div class="py-12 text-center text-slate-400 text-xs space-y-2">
                        <p>No pending proposed facts.</p>
                        <a href="{{ route('businesses.show', $business) }}" class="text-amber-600 font-semibold hover:underline">
                            &larr; Ingest more sources or trigger extraction
                        </a>
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach ($proposedFacts as $fact)
                            <div class="p-4 rounded-2xl border border-slate-200 bg-slate-50/50 hover:bg-white hover:border-amber-300 transition space-y-2">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex items-center space-x-2">
                                        <span class="px-2 py-0.5 rounded text-[11px] font-bold uppercase bg-slate-200 text-slate-800">
                                            {{ str_replace('_', ' ', $fact->field_name) }}
                                        </span>
                                        @if ($fact->confidence_score)
                                            <span class="text-[10px] text-slate-400 font-medium">
                                                Confidence: {{ round($fact->confidence_score * 100) }}%
                                            </span>
                                        @endif
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <form action="{{ route('facts.confirm', $fact) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs shadow-sm transition">
                                                ✓ Confirm
                                            </button>
                                        </form>
                                        <form action="{{ route('facts.reject', $fact) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="px-3 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold text-xs border border-rose-200 transition">
                                                ✕ Reject
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                <div class="text-sm font-semibold text-slate-900">
                                    {{ $fact->formatted_value }}
                                </div>

                                @if ($fact->evidence_excerpt)
                                    <div class="bg-amber-50/70 border-l-2 border-amber-400 px-3 py-1.5 text-xs text-amber-900 rounded-r">
                                        <span class="font-semibold text-[10px] uppercase tracking-wider text-amber-700 block">Evidence Excerpt:</span>
                                        <span class="italic font-serif">"{{ $fact->evidence_excerpt }}"</span>
                                    </div>
                                @endif

                                @if ($fact->source)
                                    <div class="text-[11px] text-slate-400">
                                        Source: <strong class="text-slate-600">{{ $fact->source->title ?: $fact->source->type }}</strong>
                                        @if($fact->source->url) · <a href="{{ $fact->source->url }}" target="_blank" class="hover:underline text-blue-500">{{ parse_url($fact->source->url, PHP_URL_HOST) }}</a> @endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Rejected Facts History -->
            @if ($rejectedFacts->isNotEmpty())
                <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm space-y-3">
                    <h3 class="text-sm font-bold text-slate-500 uppercase tracking-wider">Rejected Claims ({{ $rejectedFacts->count() }})</h3>
                    <div class="divide-y divide-slate-100 text-xs">
                        @foreach ($rejectedFacts as $rej)
                            <div class="py-2.5 flex items-center justify-between text-slate-500">
                                <div>
                                    <span class="font-semibold text-slate-700">[{{ $rej->field_name }}]</span>
                                    <span>{{ $rej->formatted_value }}</span>
                                    @if ($rej->resolution_notes) <span class="italic text-[11px] text-slate-400">({{ $rej->resolution_notes }})</span> @endif
                                </div>
                                <form action="{{ route('facts.confirm', $rej) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="text-amber-600 hover:underline text-xs font-semibold">
                                        Re-Confirm
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <!-- Column 3: Verified Facts Pool & Add Manual Fact -->
        <div class="space-y-6">
            <!-- Confirmed Facts Pool -->
            <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 font-serif-display">Verified Facts Pool</h2>
                        <p class="text-xs text-slate-500">These will feed the website generation prompt</p>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                        {{ $confirmedFacts->count() }} Verified
                    </span>
                </div>

                <div class="space-y-3 max-h-[480px] overflow-y-auto pr-1">
                    @forelse ($confirmedFacts as $cFact)
                        <div class="p-3 rounded-xl border border-emerald-100 bg-emerald-50/30 text-xs space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="font-bold uppercase text-[10px] tracking-wider text-emerald-800">
                                    {{ str_replace('_', ' ', $cFact->field_name) }}
                                </span>
                                <span class="text-emerald-600 text-[11px] font-bold">✓ Verified</span>
                            </div>
                            <div class="font-medium text-slate-900">
                                {{ $cFact->formatted_value }}
                            </div>
                            @if ($cFact->resolution_notes)
                                <div class="text-[10px] text-slate-400 italic">
                                    {{ $cFact->resolution_notes }}
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="text-center py-6 text-slate-400 text-xs">
                            No confirmed facts yet. Approve proposed facts or add verified details manually below.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Verified Media & Photos Pool -->
            @if (!empty($galleryImages) && $galleryImages->isNotEmpty())
                <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <div>
                            <h2 class="text-base font-bold text-slate-900 font-serif-display">Verified Photos ({{ $galleryImages->count() }})</h2>
                            <p class="text-xs text-slate-500">Auto-stored in Hero, Gallery & Menu</p>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-purple-100 text-purple-800">
                            ✓ Ready
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        @foreach ($galleryImages as $gImg)
                            <div class="rounded-xl border border-purple-100 bg-purple-50/20 p-2 space-y-1.5 shadow-2xs">
                                <div class="w-full h-20 rounded-lg overflow-hidden bg-slate-100 relative">
                                    <img src="{{ $gImg->public_url ?: $gImg->storage_url }}" alt="{{ $gImg->title }}" class="w-full h-full object-cover">
                                </div>
                                <div class="text-[11px] font-medium text-slate-800 truncate" title="{{ $gImg->title }}">
                                    {{ $gImg->title ?: 'Uploaded Photo' }}
                                </div>
                                <div class="text-[9px] text-emerald-700 font-bold flex items-center space-x-1">
                                    <span>✓</span>
                                    <span>Hero & Gallery Ready</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Manual Fact Addition Form -->
            <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 font-serif-display">Add Confirmed Fact Manually</h3>
                    <p class="text-xs text-slate-500">Directly add hours, address, phone or special notes</p>
                </div>

                <form action="{{ route('facts.manual', $business) }}" method="POST" class="space-y-3 text-xs">
                    @csrf

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Field Name</label>
                        <select name="field_name" required
                                class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:ring-2 focus:ring-amber-500 focus:outline-none">
                            <option value="phone">Phone Number</option>
                            <option value="address">Street Address</option>
                            <option value="email">Email Address</option>
                            <option value="website">Website Link</option>
                            <option value="opening_hours">Opening Hours</option>
                            <option value="cuisine">Cuisine / Category</option>
                            <option value="tagline">Tagline</option>
                            <option value="about">About / Story</option>
                            <option value="feature">Feature / Amenity</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Verified Value</label>
                        <textarea name="fact_value" rows="2" required placeholder="e.g. (312) 555-0199 or 123 Main St"
                                  class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:ring-2 focus:ring-amber-500 focus:outline-none"></textarea>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Owner Notes / Verification</label>
                        <input type="text" name="evidence_excerpt" placeholder="e.g. Current official business phone"
                               class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:ring-2 focus:ring-amber-500 focus:outline-none">
                    </div>

                    <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold shadow-sm transition">
                        + Save Confirmed Fact
                    </button>
                </form>
            </div>
        </div>

    </div>

</div>
@endsection
