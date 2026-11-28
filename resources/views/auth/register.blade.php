@extends('layouts.app')

@section('title', 'Register - SupperSite AI')

@section('content')
<div class="max-w-md mx-auto my-12 bg-white rounded-2xl border border-slate-200 p-8 shadow-sm">
    <div class="text-center mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Create Your Account</h1>
        <p class="text-sm text-slate-500 mt-1">Start turning your business inputs and menus into a published website</p>
    </div>

    <form action="{{ route('register') }}" method="POST" class="space-y-4">
        @csrf

        <div>
            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Your Name</label>
            <input type="text" name="name" value="{{ old('name') }}" required autofocus
                   class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Email Address</label>
            <input type="email" name="email" value="{{ old('email') }}" required
                   class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Password</label>
            <input type="password" name="password" required minlength="6"
                   class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Confirm Password</label>
            <input type="password" name="password_confirmation" required minlength="6"
                   class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
        </div>

        <button type="submit" class="w-full mt-2 py-3 px-4 rounded-xl font-semibold text-sm text-white bg-amber-600 hover:bg-amber-700 transition shadow-md shadow-amber-600/30">
            Create Account & Get Started
        </button>
    </form>

    <div class="mt-6 text-center text-xs text-slate-500">
        Already have an account?
        <a href="{{ route('login') }}" class="font-semibold text-amber-600 hover:text-amber-700 underline ml-1">Sign In</a>
    </div>
</div>
@endsection
