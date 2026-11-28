@extends('layouts.app')

@section('title', 'Conflict Resolution - ' . $business->name)

@section('content')
<div class="space-y-8">

    <!-- Header Navigation -->
    <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('businesses.show', $business) }}" class="hover:underline">{{ $business->name }}</a>
                <span>&rsaquo;</span>
                <span class="font-semibold text-slate-800">Conflict Resolution Center</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 font-serif-display">Resolve Disagreements Between Sources</h1>
            <p class="text-xs text-slate-500 mt-1">
                When independent sources disagree on single-value fields, the owner explicitly resolves them.
                Non-selected candidate claims are automatically marked rejected.
            </p>
        </div>

        <div class="flex items-center space-x-3">
            <a href="{{ route('facts.index', $business) }}" class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition">
                &larr; Back to Facts
            </a>
            <a href="{{ route('editor.index', $business) }}" class="px-5 py-2.5 rounded-xl text-xs font-bold bg-amber-600 hover:bg-amber-700 text-white shadow-sm transition">
                Open Website Editor &rarr;
            </a>
        </div>
    </div>

    <!-- Open Conflicts -->
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-bold text-slate-900 font-serif-display">
                Open Conflicts Requiring Resolution ({{ $openConflicts->count() }})
            </h2>
            @if ($openConflicts->isEmpty())
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                    ✓ All single-value fields are in harmony!
                </span>
            @endif
        </div>

        @if ($openConflicts->isEmpty())
            <div class="bg-white rounded-3xl border border-slate-200 p-12 text-center space-y-4">
                <div class="w-16 h-16 rounded-2xl bg-emerald-50 text-emerald-600 mx-auto flex items-center justify-center text-3xl">
                    🎉
                </div>
                <div class="max-w-md mx-auto space-y-1">
                    <h3 class="text-lg font-bold text-slate-900">Zero Open Conflicts</h3>
                    <p class="text-xs text-slate-500">
                        None of your selected sources have contradictory single-value fields. All verified facts are ready for website generation.
                    </p>
                </div>
                <a href="{{ route('editor.index', $business) }}" class="inline-flex items-center px-6 py-3 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs shadow-md shadow-amber-600/20 transition">
                    Generate Website Draft &rarr;
                </a>
            </div>
        @else
            <div class="space-y-6">
                @foreach ($openConflicts as $conflict)
                    <div class="bg-white rounded-3xl border border-rose-200 p-6 shadow-sm space-y-5">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <div class="flex items-center space-x-3">
                                <span class="px-3 py-1 rounded-lg bg-rose-100 text-rose-800 font-bold text-xs uppercase tracking-wider">
                                    {{ str_replace('_', ' ', $conflict->field_name) }}
                                </span>
                                <span class="text-xs text-slate-500">
                                    {{ count($conflict->candidate_facts) }} competing values found
                                </span>
                            </div>
                            <span class="text-xs text-rose-600 font-semibold bg-rose-50 px-2.5 py-0.5 rounded-full border border-rose-200">
                                Open Conflict
                            </span>
                        </div>

                        <!-- Competing Candidates Comparison Grid -->
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            @foreach ($conflict->candidate_facts as $candidate)
                                <div class="bg-slate-50 rounded-2xl border border-slate-200 p-4 flex flex-col justify-between space-y-3 hover:border-amber-400 transition">
                                    <div class="space-y-2">
                                        <div class="flex items-center justify-between text-xs">
                                            <span class="font-bold text-slate-500">Candidate Fact #{{ $candidate->id }}</span>
                                            @if ($candidate->confidence_score)
                                                <span class="text-[10px] text-slate-400 font-medium">Confidence: {{ round($candidate->confidence_score * 100) }}%</span>
                                            @endif
                                        </div>

                                        <div class="text-sm font-bold text-slate-900 bg-white p-3 rounded-xl border border-slate-200 break-words">
                                            {{ $candidate->fact_value }}
                                        </div>

                                        @if ($candidate->evidence_excerpt)
                                            <div class="text-xs text-amber-900 bg-amber-50/60 p-2.5 rounded-lg border-l-2 border-amber-400 text-[11px]">
                                                <span class="font-semibold block text-[10px] uppercase text-amber-700">Source Evidence:</span>
                                                <span class="italic font-serif">"{{ $candidate->evidence_excerpt }}"</span>
                                            </div>
                                        @endif

                                        <div class="text-[11px] text-slate-400">
                                            Source: <strong class="text-slate-600">{{ $candidate->source ? ($candidate->source->title ?: $candidate->source->type) : 'Direct Entry' }}</strong>
                                        </div>
                                    </div>

                                    <form action="{{ route('conflicts.resolveCandidate', $conflict) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="selected_fact_id" value="{{ $candidate->id }}">
                                        <button type="submit" class="w-full py-2.5 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs shadow-sm transition">
                                            ✓ Choose This Value as Truth
                                        </button>
                                    </form>
                                </div>
                            @endforeach
                        </div>

                        <!-- Manual Override Option -->
                        <div class="bg-slate-50/80 rounded-2xl border border-slate-200 p-4 space-y-3">
                            <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider">
                                Or Provide a Manual Override (None of the above are correct)
                            </h4>
                            <form action="{{ route('conflicts.resolveOverride', $conflict) }}" method="POST" class="flex flex-col sm:flex-row gap-2">
                                @csrf
                                <input type="text" name="override_value" required placeholder="Type the true verified {{ str_replace('_', ' ', $conflict->field_name) }}"
                                       class="flex-1 px-3.5 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                <button type="submit" class="px-5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs transition">
                                    Submit Override
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Resolved Conflicts Audit Trail -->
    @if ($resolvedConflicts->isNotEmpty())
        <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm space-y-4">
            <h3 class="text-sm font-bold text-slate-900 font-serif-display uppercase tracking-wider">
                Resolved Conflicts History ({{ $resolvedConflicts->count() }})
            </h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-slate-600 border-b border-slate-200">
                            <th class="py-2.5 px-3 font-semibold">Field</th>
                            <th class="py-2.5 px-3 font-semibold">Resolution Method</th>
                            <th class="py-2.5 px-3 font-semibold">Resolved Fact Value</th>
                            <th class="py-2.5 px-3 font-semibold text-right">Resolved At</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @foreach ($resolvedConflicts as $res)
                            <tr>
                                <td class="py-2.5 px-3 font-bold uppercase text-[11px] text-slate-900">
                                    {{ str_replace('_', ' ', $res->field_name) }}
                                </td>
                                <td class="py-2.5 px-3">
                                    <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                        {{ str_replace('_', ' ', $res->resolution_type ?: 'resolved') }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 font-medium text-slate-900">
                                    {{ $res->resolvedFact ? $res->resolvedFact->formatted_value : ($res->resolution_notes ?: 'N/A') }}
                                </td>
                                <td class="py-2.5 px-3 text-right text-slate-400">
                                    {{ $res->updated_at->diffForHumans() }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

</div>
@endsection
