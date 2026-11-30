@extends('layouts.app')

@section('title', $business->name . ' - Workspace Hub')

@section('content')
<div class="space-y-8">

    <!-- Header & Step Flow Indicator -->
    <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm space-y-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <div class="flex items-center space-x-3">
                    <h1 class="text-3xl font-bold text-slate-900 font-serif-display">{{ $business->name }}</h1>
                    @if ($business->status === 'published')
                        <a href="{{ route('sites.show', $business->slug) }}" target="_blank"
                           class="inline-flex items-center text-xs font-semibold px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200 hover:bg-emerald-200 transition">
                            🌐 Local /sites/{{ $business->slug }} &rarr;
                        </a>
                        <a href="https://gurunath917.github.io/SupperSite/sites/{{ $business->slug }}/" target="_blank"
                           class="inline-flex items-center text-xs font-semibold px-3 py-1 rounded-full bg-amber-100 text-amber-800 border border-amber-200 hover:bg-amber-200 transition"
                           title="View on live public internet (GitHub Pages)">
                            🌍 Live Public URL ↗
                        </a>
                        <form action="{{ route('unpublish', $business) }}" method="POST" class="inline" onsubmit="return confirm('Unpublish this website? It will be taken offline from /sites/{{ $business->slug }} immediately.');">
                            @csrf
                            <button type="submit" class="inline-flex items-center text-xs font-semibold px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 transition">
                                🛑 Unpublish
                            </button>
                        </form>
                    @else
                        <span class="inline-flex items-center text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 border border-slate-200">
                            Draft Status: {{ ucfirst(str_replace('_', ' ', $business->status)) }}
                        </span>
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-2 text-sm text-slate-500 mt-1">
                    <span>{{ $business->city }} · {{ $business->category ?: 'Business' }} · Public URL: <code class="bg-slate-100 text-slate-800 px-1.5 py-0.5 rounded font-mono text-xs">/sites/{{ $business->slug }}</code></span>
                    <button type="button" onclick="document.getElementById('edit-slug-modal').classList.remove('hidden')" class="text-xs text-amber-600 hover:text-amber-800 underline font-semibold flex items-center space-x-1">
                        <span>✏️ Change URL</span>
                    </button>
                    <a href="{{ route('businesses.export', $business) }}" class="text-xs text-slate-600 hover:text-slate-900 underline font-semibold flex items-center space-x-1" title="Download complete standalone HTML file">
                        <span>📦 Export HTML</span>
                    </a>
                </div>
            </div>

            <!-- Pipeline Shortcuts -->
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('facts.index', $business) }}"
                   class="inline-flex items-center px-4 py-2 rounded-xl text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100 transition">
                    Facts ({{ $business->facts->where('status', 'confirmed')->count() }} verified)
                </a>

                <a href="{{ route('conflicts.index', $business) }}"
                   class="inline-flex items-center px-4 py-2 rounded-xl text-xs font-semibold {{ $business->conflicts->count() > 0 ? 'bg-rose-100 text-rose-800 border border-rose-300 animate-pulse' : 'bg-slate-50 text-slate-700 border border-slate-200 hover:bg-slate-100' }} transition">
                    Conflicts ({{ $business->conflicts->count() }})
                </a>

                <a href="{{ route('editor.index', $business) }}"
                   class="inline-flex items-center px-4 py-2 rounded-xl text-xs font-semibold bg-amber-600 text-white hover:bg-amber-700 transition shadow-sm">
                    Website Editor &rarr;
                </a>
            </div>
        </div>

        <!-- 5-Step Process Bar -->
        <div class="border-t border-slate-100 pt-5">
            <div class="grid grid-cols-2 md:grid-cols-5 gap-2 text-xs">
                <div class="p-2.5 rounded-xl bg-amber-50 border border-amber-300 font-semibold text-amber-900 flex items-center space-x-2">
                    <span class="w-5 h-5 rounded-full bg-amber-600 text-white flex items-center justify-center text-[10px]">1</span>
                    <span>1. Ingest Sources</span>
                </div>
                <a href="{{ route('facts.index', $business) }}" class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-600 hover:bg-amber-50/50 hover:border-amber-200 transition flex items-center space-x-2">
                    <span class="w-5 h-5 rounded-full bg-slate-200 text-slate-700 flex items-center justify-center text-[10px]">2</span>
                    <span>2. Fact Review</span>
                </a>
                <a href="{{ route('conflicts.index', $business) }}" class="p-2.5 rounded-xl {{ $business->conflicts->count() > 0 ? 'bg-rose-50 border border-rose-200 text-rose-700 font-medium' : 'bg-slate-50 border border-slate-200 text-slate-600' }} hover:bg-amber-50/50 hover:border-amber-200 transition flex items-center space-x-2">
                    <span class="w-5 h-5 rounded-full bg-slate-200 text-slate-700 flex items-center justify-center text-[10px]">3</span>
                    <span>3. Resolve Conflicts</span>
                </a>
                <a href="{{ route('editor.index', $business) }}" class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-600 hover:bg-amber-50/50 hover:border-amber-200 transition flex items-center space-x-2">
                    <span class="w-5 h-5 rounded-full bg-slate-200 text-slate-700 flex items-center justify-center text-[10px]">4</span>
                    <span>4. Edit Sections</span>
                </a>
                <form action="{{ route('publish', $business) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="w-full text-left p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-600 hover:bg-emerald-50 hover:text-emerald-800 hover:border-emerald-200 transition flex items-center space-x-2">
                        <span class="w-5 h-5 rounded-full bg-slate-200 text-slate-700 flex items-center justify-center text-[10px]">5</span>
                        <span>5. Publish Site</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Source Ingestion Inputs (Grid of 3 panels) -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

        <!-- Panel 1: Tavily Web Search -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between space-y-4">
            <div class="space-y-2">
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </div>
                <h3 class="font-bold text-slate-900 text-base">Tavily Web Search</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Searches candidate public pages for <strong>"{{ $business->name }}" in {{ $business->city }}</strong>.
                </p>
                <div class="bg-blue-50/70 border border-blue-100 rounded-lg p-2.5 text-[11px] text-blue-800 leading-normal">
                    ⚠️ <strong>Safety Guard:</strong> Results start <strong>unselected</strong> because multiple businesses can share a name. You must review and check only matching sources.
                </div>
            </div>

            <form action="{{ route('sources.tavily', $business) }}" method="POST">
                @csrf
                <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs transition shadow-sm">
                    Search Candidate Pages
                </button>
            </form>
        </div>

        <!-- Panel 2: Direct URL / Google Business Listing -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between space-y-4">
            <div class="space-y-2">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path>
                    </svg>
                </div>
                <h3 class="font-bold text-slate-900 text-base">Direct URL / Listing</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Paste official website or public Google Business listing URL.
                </p>
                <div class="bg-amber-50/70 border border-amber-100 rounded-lg p-2.5 text-[11px] text-amber-900 leading-normal">
                    🛡️ <strong>SSRF Safe:</strong> Local/private IPs blocked. Redirects disabled. Social platforms (Instagram, Facebook, TikTok) block scrapers — upload files instead.
                </div>
            </div>

            <form action="{{ route('sources.url', $business) }}" method="POST" class="space-y-2">
                @csrf
                <input type="url" name="url" required placeholder="https://example.com/menu"
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs transition shadow-sm">
                    Fetch & Parse Link
                </button>
            </form>
        </div>

        <!-- Panel 3: PDF Menu & Photo Uploads -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between space-y-4">
            <div class="space-y-2">
                <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                    </svg>
                </div>
                <h3 class="font-bold text-slate-900 text-base">Upload Files & Photos</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Upload PDF menus, price lists, flyers, or food photos (up to 12 MB).
                </p>
                <div class="bg-purple-50/70 border border-purple-100 rounded-lg p-2.5 text-[11px] text-purple-900 leading-normal">
                    📄 <strong>Dual Storage:</strong> Original bytes saved in MySQL (<code>sources.file_binary</code>) and mirrored to storage for public gallery.
                </div>
            </div>

            <form action="{{ route('sources.upload', $business) }}" method="POST" enctype="multipart/form-data" class="space-y-2">
                @csrf
                <input type="file" name="file" required accept=".pdf,image/jpeg,image/png,image/webp,.txt"
                       class="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-purple-50 file:text-purple-700 hover:file:bg-purple-100">
                <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-purple-600 hover:bg-purple-700 text-white font-semibold text-xs transition shadow-sm">
                    Upload & Extract
                </button>
            </form>
        </div>

    </div>

    <!-- Ingested Sources Table -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden space-y-4 p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-xl font-bold text-slate-900 font-serif-display">Ingested Sources & Candidates</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Review sources below. Check the checkbox to select matching sources for fact extraction.
                </p>
            </div>
            @if ($business->sources->where('is_selected', true)->count() > 0)
                <form action="{{ route('facts.extract', $business) }}" method="POST">
                    @csrf
                    <button type="submit" class="inline-flex items-center px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-semibold text-xs shadow-sm transition">
                        ⚡ Extract Proposed Facts with Gemini
                    </button>
                </form>
            @endif
        </div>

        @if ($business->sources->isEmpty())
            <div class="text-center py-12 text-slate-400 text-xs">
                No sources added yet. Use the three panels above to search candidate web pages, submit URLs, or upload files.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 text-slate-600 border-b border-slate-200">
                            <th class="py-3 px-3 font-semibold w-16 text-center">Selected</th>
                            <th class="py-3 px-3 font-semibold">Title & Details</th>
                            <th class="py-3 px-3 font-semibold">Type</th>
                            <th class="py-3 px-3 font-semibold">Status</th>
                            <th class="py-3 px-3 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @foreach ($business->sources as $source)
                            <tr class="hover:bg-slate-50/70 transition">
                                <!-- Selection Toggle -->
                                <td class="py-3 px-3 text-center">
                                    <form action="{{ route('sources.toggle', $source) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="is_selected" value="{{ $source->is_selected ? '0' : '1' }}">
                                        <input type="checkbox" onchange="this.form.submit()" {{ $source->is_selected ? 'checked' : '' }}
                                               class="rounded text-amber-600 focus:ring-amber-500 w-4 h-4 cursor-pointer">
                                    </form>
                                </td>

                                <!-- Title and URL/File -->
                                <td class="py-3 px-3 space-y-1">
                                    <div class="font-semibold text-slate-900 flex items-center space-x-2">
                                        <span>{{ $source->title ?: 'Untitled Source' }}</span>
                                        @if ($source->isImage() && $source->storage_url)
                                            <a href="{{ $source->storage_url }}" target="_blank" class="text-amber-600 hover:underline text-[10px]">
                                                [View Photo]
                                            </a>
                                        @endif
                                    </div>
                                    @if ($source->url)
                                        <div class="text-slate-400 text-[11px] truncate max-w-md">
                                            <a href="{{ $source->url }}" target="_blank" class="hover:underline hover:text-blue-600">
                                                {{ $source->url }} &nearr;
                                            </a>
                                        </div>
                                    @endif
                                    @if ($source->failure_reason)
                                        <div class="text-rose-600 text-[11px] bg-rose-50 border border-rose-200 p-1.5 rounded max-w-lg">
                                            {{ $source->failure_reason }}
                                        </div>
                                    @endif
                                </td>

                                <!-- Type -->
                                <td class="py-3 px-3">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium uppercase
                                        @if($source->type === 'tavily_search') bg-blue-50 text-blue-700 border border-blue-200
                                        @elseif($source->type === 'pdf') bg-rose-50 text-rose-700 border border-rose-200
                                        @elseif($source->type === 'image') bg-purple-50 text-purple-700 border border-purple-200
                                        @elseif($source->type === 'url') bg-emerald-50 text-emerald-700 border border-emerald-200
                                        @else bg-slate-50 text-slate-700 border border-slate-200 @endif">
                                        {{ str_replace('_', ' ', $source->type) }}
                                    </span>
                                </td>

                                <!-- Status -->
                                <td class="py-3 px-3">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium
                                        @if($source->status === 'parsed') bg-emerald-50 text-emerald-800
                                        @elseif($source->status === 'candidate') bg-slate-100 text-slate-600
                                        @elseif($source->status === 'unavailable') bg-amber-50 text-amber-800
                                        @else bg-rose-50 text-rose-800 @endif">
                                        {{ ucfirst($source->status) }}
                                    </span>
                                </td>

                                <!-- Actions -->
                                <td class="py-3 px-3 text-right space-x-2">
                                    <form action="{{ route('sources.destroy', $source) }}" method="POST" class="inline" onsubmit="return confirm('Remove this source?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-slate-400 hover:text-rose-600 transition font-medium">
                                            Remove
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

</div>

<!-- Modal: Edit Public URL Slug -->
<div id="edit-slug-modal" class="hidden fixed inset-0 z-50 bg-black/50 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-slate-200 space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="text-base font-bold text-slate-900">Customize Public Website URL</h3>
            <button type="button" onclick="document.getElementById('edit-slug-modal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
        </div>
        <p class="text-xs text-slate-500">
            Set a clean, custom URL slug for this business. The website will be served at <code>{{ url('/sites') }}/[your-slug]</code>.
        </p>
        <form action="{{ route('businesses.updateSlug', $business) }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Public URL Slug</label>
                <div class="flex items-center rounded-xl border border-slate-300 overflow-hidden focus-within:ring-2 focus-within:ring-amber-500 focus-within:border-amber-500">
                    <span class="bg-slate-50 text-slate-500 text-xs px-3 py-2 border-r border-slate-200 font-mono select-none">/sites/</span>
                    <input type="text" name="slug" value="{{ $business->slug }}" required pattern="^[a-zA-Z0-9\-_]+$" class="flex-1 px-3 py-2 text-xs font-mono text-slate-900 focus:outline-none" placeholder="my-restaurant">
                </div>
                <p class="text-[11px] text-slate-400 mt-1">Only letters, numbers, and hyphens (e.g., <code>hotel-maratha-darbar</code>).</p>
            </div>
            <div class="flex items-center justify-end space-x-2 pt-2">
                <button type="button" onclick="document.getElementById('edit-slug-modal').classList.add('hidden')" class="px-4 py-2 text-xs font-medium text-slate-600 hover:bg-slate-100 rounded-xl transition">Cancel</button>
                <button type="submit" class="px-4 py-2 text-xs font-bold text-white bg-amber-600 hover:bg-amber-700 rounded-xl transition shadow-sm">Save New URL</button>
            </div>
        </form>
    </div>
</div>
@endsection
