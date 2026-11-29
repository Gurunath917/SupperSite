<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SupperSite AI') · Restaurant & Business Website Generator</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#fffbeb',
                            100: '#fef3c7',
                            200: '#fde68a',
                            500: '#f59e0b',
                            600: '#d97706',
                            700: '#b45309',
                            800: '#92400e',
                            900: '#78350f',
                        }
                    }
                }
            }
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .font-serif-display { font-family: 'Playfair Display', serif; }
    </style>
</head>
<body class="flex flex-col min-h-full text-slate-800 antialiased selection:bg-amber-200">

    <!-- Top Navigation -->
    <header class="bg-white/95 backdrop-blur-md border-b border-slate-200/80 sticky top-0 z-40 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <!-- Brand & Tagline -->
            <div class="flex items-center space-x-3">
                <a href="{{ route('home') }}" class="group flex items-center space-x-3 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 rounded-xl p-0.5">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-amber-600 via-amber-500 to-amber-400 flex items-center justify-center text-white shadow-md shadow-amber-500/25 ring-1 ring-amber-500/20 group-hover:scale-105 transition-transform duration-200">
                        <svg class="w-5 h-5 drop-shadow-xs" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                        </svg>
                    </div>
                    <div class="flex items-center">
                        <span class="font-extrabold text-xl tracking-tight text-slate-900 group-hover:text-slate-800 transition">
                            SupperSite <span class="text-transparent bg-clip-text bg-gradient-to-r from-amber-600 to-amber-500 font-black">AI</span>
                        </span>
                        <span class="hidden md:inline-flex items-center text-[11px] text-slate-400 font-medium ml-2.5 pl-2.5 border-l border-slate-200 tracking-wide">
                            From menu to website
                        </span>
                    </div>
                </a>
            </div>

            <!-- Action Navigation -->
            <nav class="flex items-center space-x-2 sm:space-x-3">
                @auth
                    <!-- Dashboard Link with Active State -->
                    <a href="{{ route('dashboard') }}"
                       class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-xl text-xs sm:text-sm font-semibold transition {{ request()->routeIs('dashboard*') ? 'text-amber-800 bg-amber-50/90 shadow-2xs border border-amber-200/60' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' }}">
                        <svg class="w-4 h-4 {{ request()->routeIs('dashboard*') ? 'text-amber-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                        </svg>
                        <span>Dashboard</span>
                    </a>

                    <!-- Prominent New Business Primary Button -->
                    <a href="{{ route('businesses.create') }}"
                       class="inline-flex items-center space-x-1.5 text-xs font-bold px-3.5 py-2 rounded-xl text-white shadow-sm shadow-amber-500/25 hover:shadow-md hover:shadow-amber-500/35 hover:scale-[1.02] active:scale-[0.98] transition-all duration-200"
                       style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
                        </svg>
                        <span>+ New Business</span>
                    </a>

                    <!-- User Profile & Sign Out Suite -->
                    <div class="flex items-center pl-2 sm:pl-3 border-l border-slate-200/90 space-x-2">
                        <!-- User Avatar & Name -->
                        <div class="flex items-center space-x-2 px-1.5 py-1 rounded-lg">
                            <div class="w-7 h-7 rounded-full bg-gradient-to-tr from-amber-100 to-amber-50 border border-amber-200/80 text-amber-800 flex items-center justify-center text-[11px] font-bold shadow-2xs">
                                {{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 1)) }}
                            </div>
                            <span class="text-xs font-semibold text-slate-700 hidden sm:inline max-w-[120px] truncate">
                                {{ Auth::user()->name }}
                            </span>
                        </div>

                        <!-- Sign Out Button -->
                        <form action="{{ route('logout') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit"
                                    class="inline-flex items-center space-x-1 text-xs font-medium text-slate-400 hover:text-rose-600 px-2 py-1.5 rounded-lg hover:bg-rose-50/80 transition"
                                    title="Sign out of SupperSite AI">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                </svg>
                                <span class="hidden md:inline">Sign Out</span>
                            </button>
                        </form>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="text-sm font-semibold text-slate-700 hover:text-amber-600 px-3 py-1.5 transition">
                        Sign In
                    </a>
                    <a href="{{ route('register') }}"
                       class="inline-flex items-center text-xs sm:text-sm font-bold px-4 py-2 rounded-xl text-white shadow-sm shadow-amber-500/25 hover:shadow-md hover:scale-[1.02] active:scale-[0.98] transition-all duration-200"
                       style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                        Get Started
                    </a>
                @endauth
            </nav>
        </div>
    </header>

    <!-- Alert Messages -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full mt-4">
        @if (session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 mb-4 flex items-start space-x-3 text-emerald-800 shadow-sm">
                <svg class="w-5 h-5 text-emerald-500 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                </svg>
                <div class="text-sm font-medium flex-1">{{ session('success') }}</div>
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 mb-4 flex items-start space-x-3 text-rose-800 shadow-sm">
                <svg class="w-5 h-5 text-rose-500 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                </svg>
                <div class="text-sm font-medium flex-1">{{ session('error') }}</div>
            </div>
        @endif

        @if (session('warning'))
            <div class="rounded-xl bg-amber-50 border border-amber-200 p-4 mb-4 flex items-start space-x-3 text-amber-900 shadow-sm">
                <svg class="w-5 h-5 text-amber-600 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                </svg>
                <div class="text-sm font-medium flex-1">{{ session('warning') }}</div>
            </div>
        @endif

        @if (session('info'))
            <div class="rounded-xl bg-sky-50 border border-sky-200 p-4 mb-4 flex items-start space-x-3 text-sky-800 shadow-sm">
                <svg class="w-5 h-5 text-sky-500 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                </svg>
                <div class="text-sm font-medium flex-1">{{ session('info') }}</div>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 mb-4 text-rose-800 shadow-sm">
                <div class="font-semibold text-sm mb-1">Please correct the following errors:</div>
                <ul class="list-disc pl-5 text-xs space-y-1">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <!-- Main Content -->
    <main class="flex-1 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full py-6">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 py-6 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between text-xs text-slate-500 space-y-2 sm:space-y-0">
            <div>
                <span class="font-semibold text-slate-700">SupperSite AI</span> · Never invent facts. If unsure, ask the user.
            </div>
            <div class="flex items-center space-x-4">
                <span>Laravel 12 + MySQL 8 + Gemini</span>
                <span>•</span>
                <a href="https://github.com/Gurunath917/SupperSite" target="_blank" class="hover:text-amber-600 transition underline">GitHub Repo</a>
            </div>
        </div>
    </footer>

</body>
</html>
