@extends('layouts.app')

@section('title', 'Sign In - SupperSite AI')

@section('content')
<div class="max-w-md mx-auto my-12 bg-white rounded-2xl border border-slate-200 p-8 shadow-sm">
    <div class="text-center mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Welcome Back</h1>
        <p class="text-sm text-slate-500 mt-1">Sign in to manage your businesses and published websites</p>
    </div>

    <form action="{{ route('login') }}" method="POST" class="space-y-4">
        @csrf

        <div>
            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Email Address</label>
            <input type="email" name="email" value="{{ old('email') }}" required autofocus
                   class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Password</label>
            <input type="password" name="password" required
                   class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
        </div>

        <div class="flex items-center justify-between text-xs">
            <label class="flex items-center text-slate-600">
                <input type="checkbox" name="remember" class="rounded text-amber-600 focus:ring-amber-500 mr-2">
                Remember me
            </label>
        </div>

        <button type="submit" class="w-full mt-2 py-3 px-4 rounded-xl font-semibold text-sm text-white bg-amber-600 hover:bg-amber-700 transition shadow-md shadow-amber-600/30">
            Sign In to Dashboard
        </button>
    </form>

    <div class="mt-6 text-center text-xs text-slate-500">
        Don't have an account yet?
        <a href="{{ route('register') }}" class="font-semibold text-amber-600 hover:text-amber-700 underline ml-1">Register now</a>
    </div>
</div>
@endsection
