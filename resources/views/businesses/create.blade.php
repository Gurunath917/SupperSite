@extends('layouts.app')

@section('title', 'Create Business - SupperSite AI')

@section('content')
<div class="max-w-2xl mx-auto my-8 bg-white rounded-2xl border border-slate-200 p-8 shadow-sm space-y-6">
    <div>
        <a href="{{ route('dashboard') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800 transition flex items-center mb-4">
            &larr; Back to Dashboard
        </a>
        <h1 class="text-2xl font-bold text-slate-900 font-serif-display">Create a Business Profile</h1>
        <p class="text-sm text-slate-500 mt-1">
            Provide the business name and city. These owner inputs are automatically marked as verified facts.
        </p>
    </div>

    <form action="{{ route('businesses.store') }}" method="POST" class="space-y-5">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                    Business Name <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="name" value="{{ old('name') }}" required autofocus
                       placeholder="e.g. Trattoria Bella Italia"
                       class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                    City <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="city" value="{{ old('city') }}" required
                       placeholder="e.g. Chicago, IL"
                       class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                Cuisine / Business Category
            </label>
            <input type="text" name="category" value="{{ old('category') }}"
                   placeholder="e.g. Wood-Fired Pizza & Handmade Pasta, Artisan Bakery, Specialty Coffee"
                   class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
            <p class="text-xs text-slate-400 mt-1">Helps Tavily search and AI generate accurate context.</p>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                Optional Brief Description
            </label>
            <textarea name="description" rows="3"
                      placeholder="e.g. Family-owned Italian restaurant serving authentic Sicilian recipes since 2018."
                      class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">{{ old('description') }}</textarea>
        </div>

        <div class="pt-2 flex items-center justify-between border-t border-slate-100">
            <span class="text-xs text-slate-400">Step 1 of 5 in website generation pipeline</span>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-semibold text-sm transition shadow-sm shadow-amber-600/30">
                Create & Ingest Sources &rarr;
            </button>
        </div>
    </form>
</div>
@endsection
