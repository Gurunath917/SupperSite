@extends('layouts.app')

@section('title', 'Website Not Published Yet - ' . $business->name)

@section('content')
<div class="max-w-md mx-auto my-16 bg-white p-8 rounded-3xl border border-slate-200 text-center space-y-5 shadow-sm">
    <div class="w-16 h-16 rounded-2xl bg-amber-50 text-amber-600 mx-auto flex items-center justify-center text-3xl">
        🚧
    </div>
    <div class="space-y-1">
        <h1 class="text-xl font-bold text-slate-900 font-serif-display">{{ $business->name }}</h1>
        <p class="text-xs text-slate-500">{{ $business->city }}</p>
    </div>
    <div class="bg-amber-50 rounded-xl p-4 text-xs text-amber-900 leading-relaxed border border-amber-200">
        This business website is currently in draft preparation and has not yet been published by the owner.
    </div>
    <div class="pt-2">
        <a href="{{ route('home') }}" class="inline-flex px-5 py-2.5 rounded-xl bg-slate-900 text-white font-semibold text-xs hover:bg-slate-800 transition">
            Back to SupperSite AI
        </a>
    </div>
</div>
@endsection
