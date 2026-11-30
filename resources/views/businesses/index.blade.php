@extends('layouts.app')

@section('title', 'Dashboard - SupperSite AI')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 font-serif-display">Your Businesses</h1>
            <p class="text-sm text-slate-500 mt-1">Manage source collection, fact verification, and website publishing.</p>
        </div>
        <a href="{{ route('businesses.create') }}" class="inline-flex items-center px-4 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-semibold text-sm shadow-sm transition">
            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
            </svg>
            Create New Business
        </a>
    </div>

    @if ($businesses->isEmpty())
        <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-12 text-center space-y-4">
            <div class="w-16 h-16 rounded-2xl bg-amber-50 text-amber-600 mx-auto flex items-center justify-center">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                </svg>
            </div>
            <div class="max-w-md mx-auto space-y-1">
                <h3 class="text-lg font-bold text-slate-900">No businesses created yet</h3>
                <p class="text-sm text-slate-500">Create your first business profile with a name and city to begin searching candidate pages and uploading PDF menus or photos.</p>
            </div>
            <a href="{{ route('businesses.create') }}" class="inline-flex items-center px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-semibold text-sm shadow-sm transition">
                Create First Business
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach ($businesses as $b)
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm hover:shadow-md transition flex flex-col justify-between space-y-5">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between">
                            <div>
                                <h2 class="text-lg font-bold text-slate-900 font-serif-display">{{ $b->name }}</h2>
                                <p class="text-xs text-slate-500">{{ $b->city }} @if($b->category) · {{ $b->category }} @endif</p>
                            </div>
                            @if ($b->status === 'published')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                    Published
                                </span>
                            @elseif ($b->status === 'draft_ready')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                                    Draft Ready
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                    Draft
                                </span>
                            @endif
                        </div>

                        <!-- Stats Badges -->
                        <div class="grid grid-cols-3 gap-2 py-2 border-y border-slate-100 text-center">
                            <div class="bg-slate-50 rounded-lg p-2">
                                <div class="text-xs text-slate-500 font-medium">Sources</div>
                                <div class="text-base font-bold text-slate-800">{{ $b->sources_count }}</div>
                            </div>
                            <div class="bg-slate-50 rounded-lg p-2">
                                <div class="text-xs text-slate-500 font-medium">Verified</div>
                                <div class="text-base font-bold text-emerald-600">{{ $b->confirmed_facts_count }}</div>
                            </div>
                            <div class="bg-slate-50 rounded-lg p-2">
                                <div class="text-xs text-slate-500 font-medium">Conflicts</div>
                                <div class="text-base font-bold {{ $b->open_conflicts_count > 0 ? 'text-rose-600' : 'text-slate-400' }}">
                                    {{ $b->open_conflicts_count }}
                                </div>
                            </div>
                        </div>

                        @if ($b->open_conflicts_count > 0)
                            <div class="bg-rose-50 border border-rose-200 rounded-lg p-2.5 text-xs text-rose-800 flex items-center justify-between">
                                <span class="font-medium">⚠️ {{ $b->open_conflicts_count }} open conflict(s) need resolution</span>
                                <a href="{{ route('conflicts.index', $b) }}" class="font-bold underline ml-2">Resolve &rarr;</a>
                            </div>
                        @endif
                    </div>

                    <div class="space-y-2 pt-2">
                        <div class="grid grid-cols-2 gap-2">
                            <a href="{{ route('businesses.show', $b) }}" class="text-center py-2 px-3 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 text-xs font-semibold hover:bg-amber-100 transition">
                                Manage Sources
                            </a>
                            <a href="{{ route('editor.index', $b) }}" class="text-center py-2 px-3 rounded-lg bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 transition">
                                Edit Website
                            </a>
                        </div>
                        @if ($b->status === 'published')
                            <div class="space-y-1.5">
                                <div class="flex items-center space-x-1.5">
                                    <a href="{{ route('sites.show', $b->slug) }}" target="_blank" class="flex-1 text-center py-1.5 px-3 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-semibold hover:bg-emerald-100 transition truncate">
                                        🌐 View Public Site (/sites/{{ $b->slug }}) &rarr;
                                    </a>
                                    <form action="{{ route('unpublish', $b) }}" method="POST" onsubmit="return confirm('Unpublish {{ addslashes($b->name) }}? The public site will be taken offline.');" class="inline">
                                        @csrf
                                        <button type="submit" class="py-1.5 px-2.5 rounded-lg bg-slate-100 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200 text-slate-600 border border-slate-200 text-xs font-semibold transition" title="Unpublish this website back to draft">
                                            Unpublish
                                        </button>
                                    </form>
                                </div>
                                <a href="https://gurunath917.github.io/SupperSite/sites/{{ $b->slug }}/" target="_blank" class="w-full text-center py-1.5 px-3 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 text-xs font-semibold hover:bg-amber-100 transition flex items-center justify-center space-x-1 truncate" title="Open live website on public internet (GitHub Pages)">
                                    <span>🌍 Live Public URL ↗</span>
                                </a>
                            </div>
                        @else
                            <form action="{{ route('businesses.destroy', $b) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this drafted business ({{ addslashes($b->name) }})? All its draft data will be permanently removed.');" class="block">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="w-full text-center py-1.5 px-3 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold transition flex items-center justify-center space-x-1.5">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                    </svg>
                                    <span>Delete Draft</span>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

</div>
@endsection
