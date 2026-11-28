@extends('layouts.app')

@section('title', 'SupperSite AI · From your menu to your website')

@section('content')
<div class="space-y-16 py-8">

    <!-- Hero Section -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-amber-700 via-amber-600 to-amber-800 text-white p-8 md:p-16 shadow-xl">
        <div class="relative z-10 max-w-3xl space-y-6">
            <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-amber-500/30 border border-amber-300/40 text-amber-100 text-xs font-semibold uppercase tracking-wider">
                <span>⚡ AI Builds My Website · MVP Scaffold</span>
            </div>

            <h1 class="text-4xl md:text-6xl font-extrabold tracking-tight font-serif-display leading-tight">
                From your menu to your website.
            </h1>

            <p class="text-lg md:text-xl text-amber-100 leading-relaxed font-normal">
                Turns business-owner inputs, PDF menus, photos, and verified public sources into an editable, published website.
                <strong class="text-white font-semibold">Golden Rule: Never invent facts. If unsure, ask the user.</strong>
            </p>

            <div class="flex flex-wrap gap-4 pt-2">
                @auth
                    <a href="{{ route('dashboard') }}" class="px-6 py-3.5 rounded-xl bg-white text-amber-800 font-bold hover:bg-amber-50 transition shadow-lg shadow-black/10">
                        Go to Dashboard &rarr;
                    </a>
                    <a href="{{ route('businesses.create') }}" class="px-6 py-3.5 rounded-xl bg-amber-900/40 hover:bg-amber-900/60 border border-white/20 text-white font-semibold transition">
                        + Create New Business
                    </a>
                @else
                    <a href="{{ route('register') }}" class="px-6 py-3.5 rounded-xl bg-white text-amber-800 font-bold hover:bg-amber-50 transition shadow-lg shadow-black/10">
                        Create Your Business Website &rarr;
                    </a>
                    <a href="{{ route('login') }}" class="px-6 py-3.5 rounded-xl bg-amber-900/40 hover:bg-amber-900/60 border border-white/20 text-white font-semibold transition">
                        Owner Sign In
                    </a>
                @endauth
            </div>
        </div>

        <!-- Decorative background glow -->
        <div class="absolute -right-16 -bottom-16 w-96 h-96 bg-amber-400/20 rounded-full blur-3xl pointer-events-none"></div>
    </div>

    <!-- The 5-Stage Trust Pipeline -->
    <div class="space-y-6">
        <div class="text-center max-w-2xl mx-auto space-y-2">
            <h2 class="text-3xl font-bold text-slate-900 font-serif-display">The Safety & Trust Model</h2>
            <p class="text-sm text-slate-600">
                Unlike hallucinating scrapers, SupperSite AI separates source collection from fact verification so uncertain claims are never silently treated as truth.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-3">
                <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 font-bold text-sm flex items-center justify-center">1</div>
                <h3 class="font-bold text-slate-900 text-sm">Source Ingestion</h3>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Tavily search returns candidate pages unselected. Owner uploads PDF menus, photos, or pastes links. SSRF-safe; social media platform blocks flagged.
                </p>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-3">
                <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 font-bold text-sm flex items-center justify-center">2</div>
                <h3 class="font-bold text-slate-900 text-sm">Fact Extraction</h3>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Gemini extracts proposed facts with verbatim evidence excerpts and confidence scores. All scraped items start as proposed, not facts.
                </p>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-3">
                <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 font-bold text-sm flex items-center justify-center">3</div>
                <h3 class="font-bold text-slate-900 text-sm">Conflict Resolution</h3>
                <p class="text-xs text-slate-600 leading-relaxed">
                    When sources disagree on phone, address, email, or hours, conflicts are raised. Owner explicitly chooses the truth; non-selected candidates are rejected.
                </p>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-3">
                <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 font-bold text-sm flex items-center justify-center">4</div>
                <h3 class="font-bold text-slate-900 text-sm">Verified Copy Gen</h3>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Website generation prompt receives ONLY verified facts. Owner reviews structured JSON sections and can regenerate any section with AI.
                </p>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-3">
                <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 font-bold text-sm flex items-center justify-center">5</div>
                <h3 class="font-bold text-slate-900 text-sm">Snapshot Publish</h3>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Publishes immutable snapshot to <code>/sites/{slug}</code>. Later edits in the editor do NOT alter the live public site until republished.
                </p>
            </div>
        </div>
    </div>

    <!-- Core Architecture & Edge Cases Handled -->
    <div class="bg-white rounded-3xl border border-slate-200 p-8 shadow-sm space-y-6">
        <h2 class="text-2xl font-bold text-slate-900 font-serif-display">Architecture & Edge-Case Protection</h2>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-sm">
            <div class="space-y-2">
                <div class="font-bold text-slate-900 flex items-center space-x-2">
                    <span class="text-emerald-600">🛡️</span>
                    <span>SSRF Protection</span>
                </div>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Destination hostnames are resolved before connection. Localhost (127.0.0.1, ::1) and RFC 1918 private/reserved IP blocks are strictly blocked. HTTP redirects are disabled to prevent redirection into internal networks.
                </p>
            </div>

            <div class="space-y-2">
                <div class="font-bold text-slate-900 flex items-center space-x-2">
                    <span class="text-amber-600">👥</span>
                    <span>Duplicate Names & Candidates</span>
                </div>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Several businesses can share a name in the same city. Tavily search results start <strong>unselected</strong>. The business owner must explicitly select only matching sources before facts are extracted.
                </p>
            </div>

            <div class="space-y-2">
                <div class="font-bold text-slate-900 flex items-center space-x-2">
                    <span class="text-indigo-600">📱</span>
                    <span>Social Media Blocking Notice</span>
                </div>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Instagram, Facebook, and TikTok aggressively block automated scrapers. When submitted, SupperSite AI identifies the platform and politely requests a screenshot, PDF menu, photo, or typed text instead.
                </p>
            </div>

            <div class="space-y-2">
                <div class="font-bold text-slate-900 flex items-center space-x-2">
                    <span class="text-rose-600">⚡</span>
                    <span>Disagreements & Conflicts</span>
                </div>
                <p class="text-xs text-slate-600 leading-relaxed">
                    When sources disagree on single-value fields (e.g. two phone numbers or two opening hour schedules), an open conflict is flagged. The owner resolves it side-by-side or enters a manual override.
                </p>
            </div>

            <div class="space-y-2">
                <div class="font-bold text-slate-900 flex items-center space-x-2">
                    <span class="text-blue-600">💾</span>
                    <span>Dual Storage Architecture</span>
                </div>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Upload bytes are saved in MySQL (<code>sources.file_binary</code>) for complete database archival, and mirrored to Laravel storage for lightning-fast public gallery delivery.
                </p>
            </div>

            <div class="space-y-2">
                <div class="font-bold text-slate-900 flex items-center space-x-2">
                    <span class="text-purple-600">🔒</span>
                    <span>Immutable Published Snapshots</span>
                </div>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Publishing compiles an immutable snapshot in <code>published_sites</code>. Draft edits do not touch the live website until explicitly republished by the owner.
                </p>
            </div>
        </div>
    </div>

</div>
@endsection
