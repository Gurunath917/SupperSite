@extends('layouts.app')

@section('title', 'Website Draft Editor - ' . $business->name)

@section('content')
<div class="space-y-8">

    <!-- Header & Action Bar -->
    <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('businesses.show', $business) }}" class="hover:underline">{{ $business->name }}</a>
                <span>&rsaquo;</span>
                <span class="font-semibold text-slate-800">Website Draft Editor</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 font-serif-display">Website Sections & Copy Generator</h1>
            <p class="text-xs text-slate-500 mt-1">
                Grounded in <strong>{{ $confirmedFactsCount }} verified facts</strong>. Customize themes, upload background images, attach dish photos, and edit section copy.
            </p>
            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500 mt-1.5">
                <span>Public URL: <code class="bg-slate-100 text-slate-800 px-1.5 py-0.5 rounded font-mono text-[11px]">/sites/{{ $business->slug }}</code></span>
                <button type="button" onclick="document.getElementById('edit-slug-modal').classList.remove('hidden')" class="text-amber-600 hover:text-amber-800 underline font-semibold flex items-center space-x-1">
                    <span>✏️ Change URL</span>
                </button>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('editor.preview', $business) }}" target="_blank"
               class="px-3.5 py-2.5 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition flex items-center space-x-1.5">
                <span>👁️</span>
                <span>Live Preview</span>
            </a>

            <!-- Full Draft Generation Trigger -->
            <form action="{{ route('editor.generate', $business) }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="px-3.5 py-2.5 rounded-xl text-xs font-semibold bg-amber-500 hover:bg-amber-600 text-white shadow-sm transition flex items-center space-x-1.5">
                    <span>⚡</span>
                    <span>Regenerate Draft</span>
                </button>
            </form>

            <!-- Export Static HTML -->
            <a href="{{ route('businesses.export', $business) }}"
               class="px-3.5 py-2.5 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 transition flex items-center space-x-1.5"
               title="Download standalone HTML file to host on Netlify, GitHub Pages, or Vercel">
                <span>📦</span>
                <span>Export HTML</span>
            </a>

            <!-- Final Publish / Update Live Site Button -->
            <form action="{{ route('publish', $business) }}" method="POST" class="inline"
                  onsubmit="return confirm('{{ $business->status === 'published' ? 'Update the live published site at /sites/' . $business->slug . ' with these latest changes?' : 'Publish this website snapshot to /sites/' . $business->slug . '? It will be publicly viewable immediately.' }}')">
                @csrf
                <button type="submit" class="px-4 py-2.5 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-md shadow-emerald-600/20 transition flex items-center space-x-1.5">
                    <span>🚀</span>
                    <span>{{ $business->status === 'published' ? 'Update & Re-Publish Live Site' : 'Approve & Publish Website' }}</span>
                </button>
            </form>

            @if ($business->status === 'published')
                <!-- Live Public URL Button -->
                <a href="https://gurunath917.github.io/SupperSite/sites/{{ $business->slug }}/" target="_blank"
                   class="px-3.5 py-2.5 rounded-xl text-xs font-semibold bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 transition flex items-center space-x-1.5"
                   title="View on live public internet (GitHub Pages)">
                    <span>🌍</span>
                    <span>Live Public URL ↗</span>
                </a>

                <!-- Unpublish Button -->
                <form action="{{ route('unpublish', $business) }}" method="POST" class="inline"
                      onsubmit="return confirm('Unpublish this website? It will be taken offline from /sites/{{ $business->slug }} immediately.')">
                    @csrf
                    <button type="submit" class="px-3 py-2.5 rounded-xl text-xs font-semibold bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 transition flex items-center space-x-1.5" title="Take down live website back to draft">
                        <span>🛑</span>
                        <span>Unpublish</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    @if (!$draft || empty($draft->sections))
        <!-- No Draft Generated Yet -->
        <div class="bg-white rounded-3xl border border-dashed border-slate-300 p-12 text-center space-y-4">
            <div class="w-16 h-16 rounded-2xl bg-amber-50 text-amber-600 mx-auto flex items-center justify-center text-3xl">
                ✨
            </div>
            <div class="max-w-md mx-auto space-y-1">
                <h3 class="text-lg font-bold text-slate-900">Website Draft Not Generated Yet</h3>
                <p class="text-xs text-slate-500">
                    Click the button below to turn your verified facts (name, city, hours, phone, menu items, photos) into a complete structured website draft.
                </p>
            </div>
            <form action="{{ route('editor.generate', $business) }}" method="POST">
                @csrf
                <button type="submit" class="px-6 py-3 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs shadow-md shadow-amber-600/30 transition">
                    Generate Website Draft from Verified Facts &rarr;
                </button>
            </form>
        </div>
    @else
        @php
            $currentThemeId = $draft->theme_config['id'] ?? 'warm_tuscan';
        @endphp

        <!-- Curated Color Theme Selector Card -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-100 pb-4">
                <div>
                    <div class="flex items-center space-x-2">
                        <span class="text-xl">🎨</span>
                        <h2 class="text-base font-bold text-slate-900 font-serif-display">Curated Color & Atmosphere Themes</h2>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Hand-crafted, accessible palettes optimized for hospitality conversion. Select any theme to apply it instantly.
                    </p>
                </div>
                <div class="text-xs font-semibold text-amber-700 bg-amber-50 px-3 py-1.5 rounded-full border border-amber-200 self-start sm:self-auto">
                    Active: {{ $draft->theme_config['name'] ?? 'Warm Tuscan' }}
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5 pt-1">
                @foreach ($availableThemes as $tId => $theme)
                    @php
                        $isActive = ($tId === $currentThemeId);
                    @endphp
                    <div class="rounded-2xl border transition relative p-4 flex flex-col justify-between {{ $isActive ? 'border-amber-500 bg-amber-50/40 ring-2 ring-amber-400 shadow-sm' : 'border-slate-200 bg-slate-50/40 hover:border-slate-300 hover:bg-white' }}">
                        @if ($isActive)
                            <div class="absolute -top-2.5 right-3 bg-amber-600 text-white text-[10px] font-bold px-2 py-0.5 rounded-full shadow-sm">
                                ✓ Active
                            </div>
                        @endif

                        <div class="space-y-3">
                            <!-- Swatches -->
                            <div class="flex items-center space-x-1.5">
                                <span class="w-6 h-6 rounded-full border border-black/10 shadow-sm" style="background-color: {{ $theme['primary_color'] }}" title="Primary: {{ $theme['primary_color'] }}"></span>
                                <span class="w-6 h-6 rounded-full border border-black/10 shadow-sm" style="background-color: {{ $theme['dark_section'] }}" title="Dark: {{ $theme['dark_section'] }}"></span>
                                <span class="w-6 h-6 rounded-full border border-black/10 shadow-sm" style="background-color: {{ $theme['accent_color'] }}" title="Accent: {{ $theme['accent_color'] }}"></span>
                                <span class="w-6 h-6 rounded-full border border-black/10 shadow-sm" style="background-color: {{ $theme['background_color'] }}" title="Background"></span>
                            </div>

                            <div>
                                <h4 class="text-xs font-bold text-slate-900">{{ $theme['name'] }}</h4>
                                <p class="text-[11px] text-slate-500 mt-1 leading-snug">{{ $theme['description'] }}</p>
                            </div>
                        </div>

                        <div class="pt-4 mt-auto">
                            @if ($isActive)
                                <span class="block text-center text-[11px] font-semibold text-amber-700 py-1.5 bg-amber-100/70 rounded-lg">
                                    Current Theme
                                </span>
                            @else
                                <form action="{{ route('editor.theme', $business) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="theme_id" value="{{ $tId }}">
                                    <button type="submit" class="w-full py-1.5 px-3 rounded-lg bg-white hover:bg-slate-900 hover:text-white border border-slate-300 text-slate-700 text-[11px] font-semibold transition shadow-2xs">
                                        Apply Palette
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Section Editor Cards -->
        <div class="space-y-6">
            <div class="flex items-center justify-between text-xs text-slate-500 px-1">
                <span>Draft Version {{ $draft->version }} · Updated {{ $draft->updated_at->diffForHumans() }}</span>
                <span>Visual controls available below for Hero Background and Menu Dish Photos.</span>
            </div>

            @php
                $sectionMeta = [
                    'hero' => ['name' => 'Hero Banner', 'icon' => '🌟', 'desc' => 'Main headline, badge, subheadline, background photo, and primary call-to-actions.'],
                    'about' => ['name' => 'About & Story', 'icon' => '📖', 'desc' => 'Restaurant background, culinary story, and verified highlight bullet points.'],
                    'menu' => ['name' => 'Menu & Offerings', 'icon' => '🍽️', 'desc' => 'Categorized menu items with prices, descriptions, dish photos, and dietary badges.'],
                    'hours_location' => ['name' => 'Hours & Location', 'icon' => '📍', 'desc' => 'Verified operating hours, address, phone number, and directions.'],
                    'gallery' => ['name' => 'Photo Gallery', 'icon' => '📸', 'desc' => 'Owner-uploaded photos served from Laravel public storage disk.'],
                    'contact' => ['name' => 'Contact & Booking', 'icon' => '✉️', 'desc' => 'Direct reservation details, inquiries, and booking instructions.'],
                ];
            @endphp

            @foreach ($draft->sections as $secKey => $secData)
                @php
                    $meta = $sectionMeta[$secKey] ?? ['name' => ucfirst($secKey), 'icon' => '⚙️', 'desc' => 'Custom section parameters.'];
                @endphp

                <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden" id="section-{{ $secKey }}">
                    <!-- Section Header -->
                    <div class="p-6 bg-slate-50/50 border-b border-slate-100 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                        <div class="flex items-start space-x-3">
                            <span class="text-2xl">{{ $meta['icon'] }}</span>
                            <div>
                                <h3 class="text-base font-bold text-slate-900 font-serif-display">{{ $meta['name'] }}</h3>
                                <p class="text-xs text-slate-500">{{ $meta['desc'] }}</p>
                            </div>
                        </div>

                        <!-- Regenerate prompt toggle -->
                        <button type="button" onclick="document.getElementById('ai-box-{{ $secKey }}').classList.toggle('hidden')"
                                class="inline-flex items-center text-xs font-semibold px-3 py-1.5 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100 transition">
                            ⚡ Regenerate Section Copy
                        </button>
                    </div>

                    <!-- Section Regeneration Collapsible Box -->
                    <div id="ai-box-{{ $secKey }}" class="hidden bg-amber-50/70 p-4 border-b border-amber-200 space-y-2">
                        <form action="{{ route('editor.regenerateSection', [$business, $secKey]) }}" method="POST" class="space-y-2">
                            @csrf
                            <label class="block text-xs font-bold text-amber-900">
                                Custom Instructions for {{ $meta['name'] }} (Optional):
                            </label>
                            <div class="flex gap-2">
                                <input type="text" name="instructions" placeholder="e.g. Make headline more warm and welcoming, emphasize family recipes"
                                       class="flex-1 px-3 py-2 text-xs rounded-lg border border-amber-300 focus:outline-none focus:ring-2 focus:ring-amber-500 bg-white">
                                <button type="submit" class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white font-semibold text-xs rounded-lg transition">
                                    Regenerate {{ $meta['name'] }}
                                </button>
                            </div>
                            <p class="text-[11px] text-amber-700">
                                Grounded strictly in verified business facts.
                            </p>
                        </form>
                    </div>

                    {{-- SPECIAL OPTIMIZATION 1: HERO BACKGROUND IMAGE CONTROLS --}}
                    @if ($secKey === 'hero')
                        @php
                            $currentHeroBg = $secData['background_image'] ?? ($secData['hero_image'] ?? null);
                        @endphp
                        <div class="bg-gradient-to-r from-amber-50/60 to-orange-50/40 p-6 border-b border-amber-100 space-y-4">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div>
                                    <div class="flex items-center space-x-2 text-sm font-bold text-slate-900">
                                        <span>🖼️</span>
                                        <span>Hero Section Business Background Image</span>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        Set a restaurant or atmosphere photo to display behind the hero headline with an automatic cinematic dark contrast overlay.
                                    </p>
                                </div>
                                @if (!empty($currentHeroBg))
                                    <form action="{{ route('editor.heroBackground', $business) }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="remove_background" value="1">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 text-xs font-semibold hover:bg-rose-100 transition">
                                            ✕ Remove Background Photo (Use Theme Gradient)
                                        </button>
                                    </form>
                                @endif
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-start pt-1">
                                <!-- Current Background Preview -->
                                <div class="bg-white rounded-2xl border border-amber-200 p-3.5 space-y-2 shadow-2xs">
                                    <span class="text-[11px] uppercase tracking-wider font-bold text-slate-500 block">Current Background</span>
                                    @if (!empty($currentHeroBg))
                                        <div class="relative w-full h-36 rounded-xl overflow-hidden bg-slate-900 group">
                                            <img src="{{ $currentHeroBg }}" alt="Hero Background" class="w-full h-full object-cover">
                                            <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/40 to-black/60 flex items-center justify-center p-3 text-center">
                                                <div class="text-white">
                                                    <div class="text-xs font-bold font-serif-display">{{ $business->name }}</div>
                                                    <div class="text-[10px] text-amber-300">Photo Active in Hero</div>
                                                </div>
                                            </div>
                                        </div>
                                    @else
                                        <div class="w-full h-36 rounded-xl border border-dashed border-slate-300 flex flex-col items-center justify-center text-center p-4 bg-slate-50">
                                            <span class="text-2xl mb-1">🎨</span>
                                            <span class="text-xs font-semibold text-slate-700">Theme Gradient Active</span>
                                            <span class="text-[10px] text-slate-400 mt-0.5">Upload or select a photo to display behind your headline</span>
                                        </div>
                                    @endif
                                </div>

                                <!-- Direct File Upload -->
                                <div class="bg-white rounded-2xl border border-amber-200 p-3.5 space-y-3 shadow-2xs">
                                    <span class="text-[11px] uppercase tracking-wider font-bold text-slate-500 block">Upload New Photo</span>
                                    <form action="{{ route('editor.heroBackground', $business) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                                        @csrf
                                        <p class="text-[11px] text-slate-500">
                                            Upload a landscape JPG/PNG photo of your dining room, storefront, or kitchen.
                                        </p>
                                        <input type="file" name="background_file" accept="image/*" required
                                               class="w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-amber-100 file:text-amber-800 hover:file:bg-amber-200 cursor-pointer">
                                        <button type="submit" class="w-full py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs shadow-sm transition">
                                            Upload & Apply to Hero &rarr;
                                        </button>
                                    </form>
                                </div>

                                <!-- Pick from Existing Gallery Images -->
                                <div class="bg-white rounded-2xl border border-amber-200 p-3.5 space-y-2 shadow-2xs">
                                    <span class="text-[11px] uppercase tracking-wider font-bold text-slate-500 block">Select from Gallery</span>
                                    @if ($galleryImages->isNotEmpty())
                                        <div class="grid grid-cols-3 gap-2 max-h-36 overflow-y-auto pr-1">
                                            @foreach ($galleryImages as $gImg)
                                                <form action="{{ route('editor.heroBackground', $business) }}" method="POST" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="background_url" value="{{ $gImg->public_url }}">
                                                    <button type="submit" title="Apply '{{ $gImg->title }}' as hero background"
                                                            class="w-full aspect-square rounded-lg overflow-hidden border border-slate-200 hover:border-amber-500 hover:ring-2 hover:ring-amber-400 transition block relative group">
                                                        <img src="{{ $gImg->public_url }}" alt="{{ $gImg->title }}" class="w-full h-full object-cover group-hover:scale-105 transition">
                                                        <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center text-[10px] text-white font-bold">
                                                            Apply
                                                        </div>
                                                    </button>
                                                </form>
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="text-xs text-slate-400 py-6 text-center">
                                            No photos uploaded yet. Upload a photo on the left or in <a href="{{ route('businesses.show', $business) }}" class="underline text-amber-700">Sources Hub</a>.
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- SPECIAL OPTIMIZATION 2: VISUAL INTERACTIVE DISH PHOTO MANAGER --}}
                    @if ($secKey === 'menu')
                        <div class="bg-gradient-to-r from-amber-50/70 to-orange-50/40 p-6 border-b border-amber-100 space-y-5">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div>
                                    <div class="flex items-center space-x-2 text-sm font-bold text-slate-900">
                                        <span>🍽️</span>
                                        <span>Visual Dish Photo Manager</span>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        Easily attach or upload a photo for each food item. Visitors can tap dish photos on the website to open a full-resolution lightbox.
                                    </p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($galleryImages->isNotEmpty())
                                        <form action="{{ route('editor.autoAssignDishPhotos', $business) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold transition shadow-2xs flex items-center space-x-1">
                                                <span>⚡</span>
                                                <span>Auto-Assign Photos to All Dishes</span>
                                            </button>
                                        </form>
                                    @endif
                                    <a href="{{ route('businesses.show', $business) }}" class="text-xs text-amber-700 font-semibold hover:underline">
                                        + Upload More Photos &rarr;
                                    </a>
                                </div>
                            </div>

                            @if (!empty($secData['categories']) && is_array($secData['categories']))
                                <div class="space-y-6">
                                    @foreach ($secData['categories'] as $catIdx => $cat)
                                        <div class="bg-white rounded-2xl border border-amber-200/80 p-4 space-y-3 shadow-2xs">
                                            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                                                <h4 class="font-bold text-xs uppercase tracking-wider text-amber-900 font-serif-display">
                                                    {{ $cat['category_name'] ?? 'Category ' . ($catIdx + 1) }}
                                                </h4>
                                                <span class="text-[11px] text-slate-400">
                                                    {{ count($cat['items'] ?? []) }} items
                                                </span>
                                            </div>

                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                                @foreach ($cat['items'] ?? [] as $dishIdx => $dish)
                                                    @php
                                                        $dishImg = $dish['image'] ?? null;
                                                    @endphp
                                                    <div class="rounded-xl border border-slate-200 p-3 bg-slate-50/50 hover:bg-white hover:border-amber-300 transition flex items-start gap-3">
                                                        <!-- Dish Photo Thumbnail -->
                                                        <div class="w-16 h-16 rounded-lg overflow-hidden shrink-0 bg-slate-200 border border-slate-300 relative group">
                                                            @if (!empty($dishImg))
                                                                <img src="{{ $dishImg }}" alt="{{ $dish['name'] ?? '' }}" class="w-full h-full object-cover">
                                                                <form action="{{ route('editor.dishPhoto', $business) }}" method="POST" class="absolute inset-0 bg-black/60 opacity-0 group-hover:opacity-100 transition flex items-center justify-center">
                                                                    @csrf
                                                                    <input type="hidden" name="category_idx" value="{{ $catIdx }}">
                                                                    <input type="hidden" name="dish_idx" value="{{ $dishIdx }}">
                                                                    <input type="hidden" name="remove" value="1">
                                                                    <button type="submit" title="Remove photo" class="text-rose-300 hover:text-white text-xs font-bold">
                                                                        ✕ Remove
                                                                    </button>
                                                                </form>
                                                            @else
                                                                <div class="w-full h-full flex flex-col items-center justify-center text-slate-400 text-xs text-center p-1">
                                                                    <span>📷</span>
                                                                    <span class="text-[9px]">No photo</span>
                                                                </div>
                                                            @endif
                                                        </div>

                                                        <!-- Dish Info & Instant Actions -->
                                                        <div class="flex-1 min-w-0 space-y-1.5">
                                                            <div class="flex items-start justify-between gap-1">
                                                                <div class="font-bold text-xs text-slate-900 truncate" title="{{ html_entity_decode($dish['name'] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8') }}">
                                                                    {{ html_entity_decode($dish['name'] ?? 'Untitled Dish', ENT_QUOTES | ENT_HTML5, 'UTF-8') }}
                                                                </div>
                                                                @if (!empty($dish['price']))
                                                                    <span class="text-[11px] font-bold text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded border border-amber-200 shrink-0">
                                                                        {{ html_entity_decode($dish['price'], ENT_QUOTES | ENT_HTML5, 'UTF-8') }}
                                                                    </span>
                                                                @endif
                                                            </div>

                                                            @if (!empty($dish['description']))
                                                                <p class="text-[11px] text-slate-500 line-clamp-1">{{ html_entity_decode($dish['description'], ENT_QUOTES | ENT_HTML5, 'UTF-8') }}</p>
                                                            @endif

                                                            <!-- Photo Assignment Controls -->
                                                            <div class="flex flex-wrap items-center gap-1.5 pt-1">
                                                                <!-- Direct Upload Button -->
                                                                <form action="{{ route('editor.dishPhoto', $business) }}" method="POST" enctype="multipart/form-data" class="inline">
                                                                    @csrf
                                                                    <input type="hidden" name="category_idx" value="{{ $catIdx }}">
                                                                    <input type="hidden" name="dish_idx" value="{{ $dishIdx }}">
                                                                    <label class="cursor-pointer inline-flex items-center px-2 py-0.5 text-[10px] font-semibold rounded bg-amber-500 hover:bg-amber-600 text-white transition shadow-2xs">
                                                                        <span>📷 Upload Photo</span>
                                                                        <input type="file" name="dish_file" accept="image/*" class="hidden" onchange="this.form.submit()">
                                                                    </label>
                                                                </form>

                                                                <!-- Pick from Gallery Dropdown -->
                                                                @if ($galleryImages->isNotEmpty())
                                                                    <form action="{{ route('editor.dishPhoto', $business) }}" method="POST" class="inline">
                                                                        @csrf
                                                                        <input type="hidden" name="category_idx" value="{{ $catIdx }}">
                                                                        <input type="hidden" name="dish_idx" value="{{ $dishIdx }}">
                                                                        <select name="dish_url" onchange="if(this.value) this.form.submit()"
                                                                                class="text-[10px] py-0.5 px-1.5 rounded border border-slate-300 bg-white text-slate-700 focus:outline-none focus:ring-1 focus:ring-amber-500 max-w-[130px] truncate">
                                                                            <option value="">Gallery photo...</option>
                                                                            @foreach ($galleryImages as $gImg)
                                                                                <option value="{{ $gImg->public_url }}" {{ ($dishImg === $gImg->public_url) ? 'selected' : '' }}>
                                                                                    {{ $gImg->title ?: 'Photo ' . $gImg->id }}
                                                                                </option>
                                                                            @endforeach
                                                                        </select>
                                                                    </form>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @elseif ($secKey === 'gallery')
                        <!-- Visual Photo Gallery Manager -->
                        @php
                            $currentGallery = $secData['images'] ?? [];
                            $galleryTitle = $secData['title'] ?? 'Photo Gallery';
                            $gallerySubtitle = $secData['subtitle'] ?? 'A glimpse into our kitchen, ambiance, and dining experience.';
                        @endphp

                        <div class="p-6 border-b border-slate-100 bg-amber-50/20 space-y-6">
                            <!-- Gallery Header & Actions Bar -->
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white rounded-2xl border border-amber-200/80 p-4 shadow-2xs">
                                <div>
                                    <h4 class="text-sm font-bold text-slate-900 flex items-center space-x-2">
                                        <span>📸</span>
                                        <span>Website Photo Gallery</span>
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                            {{ count($currentGallery) }} {{ count($currentGallery) === 1 ? 'Photo' : 'Photos' }}
                                        </span>
                                    </h4>
                                    <p class="text-xs text-slate-500 mt-1">
                                        Upload restaurant atmosphere, kitchen, and culinary photos. Visitors can click any photo on your website to open high-resolution fullscreen lightbox.
                                    </p>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <a href="{{ route('businesses.show', $business) }}" class="text-xs text-amber-700 font-semibold hover:underline flex items-center space-x-1">
                                        <span>+ Manage Sources Hub &rarr;</span>
                                    </a>
                                </div>
                            </div>

                            <!-- Add New Photo Controls -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <!-- 1. Direct File Upload to Gallery -->
                                <div class="bg-white rounded-2xl border border-amber-200 p-4 space-y-3 shadow-2xs">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] uppercase tracking-wider font-bold text-slate-700 flex items-center space-x-1.5">
                                            <span>📤</span>
                                            <span>Upload New Photo to Gallery</span>
                                        </span>
                                        <span class="text-[10px] text-slate-400">JPG, PNG, WebP (up to 12MB)</span>
                                    </div>
                                    <form action="{{ route('editor.galleryAdd', $business) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                                        @csrf
                                        <div>
                                            <input type="file" name="image_file" required accept="image/*"
                                                   class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-amber-100 file:text-amber-800 hover:file:bg-amber-200 cursor-pointer border border-slate-200 rounded-xl p-1 bg-slate-50">
                                        </div>
                                        <div class="flex gap-2">
                                            <input type="text" name="caption" placeholder="Optional caption (e.g. Handmade Fettuccine with Truffle)"
                                                   class="flex-1 text-xs px-3 py-2 rounded-xl border border-slate-200 focus:outline-none focus:ring-1 focus:ring-amber-500">
                                            <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs transition shadow-2xs shrink-0 flex items-center space-x-1">
                                                <span>+</span>
                                                <span>Upload Photo</span>
                                            </button>
                                        </div>
                                    </form>
                                </div>

                                <!-- 2. Pick from Existing Uploaded Sources -->
                                <div class="bg-white rounded-2xl border border-amber-200 p-4 space-y-3 shadow-2xs">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] uppercase tracking-wider font-bold text-slate-700 flex items-center space-x-1.5">
                                            <span>🖼️</span>
                                            <span>Add from Uploaded Sources</span>
                                        </span>
                                        <span class="text-[10px] text-slate-400">{{ $galleryImages->count() }} photos available</span>
                                    </div>

                                    @if ($galleryImages->isNotEmpty())
                                        <form action="{{ route('editor.galleryAdd', $business) }}" method="POST" class="space-y-3">
                                            @csrf
                                            <div class="flex gap-2">
                                                <select name="image_url" required
                                                        class="flex-1 text-xs px-3 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 focus:outline-none focus:ring-1 focus:ring-amber-500 truncate">
                                                    <option value="">Select a source photo to add...</option>
                                                    @foreach ($galleryImages as $sImg)
                                                        <option value="{{ $sImg->public_url }}">
                                                            {{ $sImg->title ?: 'Photo #' . $sImg->id }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs transition shadow-2xs shrink-0 flex items-center space-x-1">
                                                    <span>+</span>
                                                    <span>Add to Gallery</span>
                                                </button>
                                            </div>
                                            <input type="text" name="caption" placeholder="Custom display caption (optional)"
                                                   class="w-full text-xs px-3 py-2 rounded-xl border border-slate-200 focus:outline-none focus:ring-1 focus:ring-amber-500">
                                        </form>
                                    @else
                                        <div class="text-xs text-slate-400 py-4 text-center bg-slate-50 rounded-xl border border-dashed border-slate-200">
                                            No photos uploaded to Sources yet. Use the upload box on the left!
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- 3. Current Photos in Gallery (Grid with Update & Delete controls) -->
                            <div class="space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-slate-800 uppercase tracking-wider">
                                        Current Photos Displayed in Gallery ({{ count($currentGallery) }})
                                    </span>
                                    <span class="text-[11px] text-slate-400">Click Delete to remove any unwanted or placeholder image</span>
                                </div>

                                @if (!empty($currentGallery))
                                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                                        @foreach ($currentGallery as $gIdx => $gItem)
                                            @php
                                                $gUrl = $gItem['url'] ?? '';
                                                $gCaption = $gItem['caption'] ?? $business->name;
                                            @endphp
                                            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs flex flex-col group hover:shadow-md transition">
                                                <!-- Image Thumbnail Preview -->
                                                <div class="w-full aspect-square bg-slate-100 relative overflow-hidden">
                                                    <img src="{{ $gUrl }}" alt="{{ $gCaption }}" class="w-full h-full object-cover">
                                                    <span class="absolute top-2 left-2 px-2 py-0.5 rounded-full text-[10px] font-bold bg-black/70 text-white">
                                                        #{{ $gIdx + 1 }}
                                                    </span>
                                                </div>

                                                <!-- Caption Edit & Action Buttons -->
                                                <div class="p-3 space-y-2.5 flex-1 flex flex-col justify-between">
                                                    <form action="{{ route('editor.galleryUpdate', $business) }}" method="POST" class="space-y-1.5">
                                                        @csrf
                                                        <input type="hidden" name="image_idx" value="{{ $gIdx }}">
                                                        <label class="text-[10px] font-bold uppercase text-slate-400 block">Caption / Title</label>
                                                        <div class="flex gap-1">
                                                            <input type="text" name="caption" value="{{ $gCaption }}"
                                                                   class="w-full text-xs px-2.5 py-1.5 rounded-lg border border-slate-200 focus:outline-none focus:ring-1 focus:ring-amber-500">
                                                            <button type="submit" title="Save caption"
                                                                    class="px-2.5 py-1.5 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-800 text-xs font-bold transition">
                                                                Save
                                                            </button>
                                                        </div>
                                                    </form>

                                                    <div class="pt-2 border-t border-slate-100 flex items-center justify-between">
                                                        <!-- Shortcut: Set as Hero Background -->
                                                        <form action="{{ route('editor.heroBackground', $business) }}" method="POST" class="inline">
                                                            @csrf
                                                            <input type="hidden" name="background_url" value="{{ $gUrl }}">
                                                            <button type="submit" class="text-[11px] text-amber-700 hover:text-amber-900 font-semibold flex items-center space-x-1" title="Set this photo as Hero background">
                                                                <span>🌟</span>
                                                                <span>Set Hero</span>
                                                            </button>
                                                        </form>

                                                        <!-- Delete Photo from Gallery -->
                                                        <form action="{{ route('editor.galleryDelete', $business) }}" method="POST" class="inline"
                                                              onsubmit="return confirm('Delete this photo from the website gallery?')">
                                                            @csrf
                                                            <input type="hidden" name="image_idx" value="{{ $gIdx }}">
                                                            <button type="submit" class="text-[11px] text-rose-600 hover:text-rose-800 font-semibold flex items-center space-x-1">
                                                                <span>🗑️</span>
                                                                <span>Delete</span>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="p-8 text-center bg-white rounded-2xl border border-dashed border-amber-300 space-y-2">
                                        <span class="text-3xl block">📸</span>
                                        <p class="text-xs font-semibold text-slate-700">Your Photo Gallery is currently empty.</p>
                                        <p class="text-xs text-slate-500 max-w-sm mx-auto">
                                            Upload food and dining room photos using the forms above to showcase your kitchen and ambiance on your website!
                                        </p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif

                    <!-- Collapsible JSON Editor Form (Advanced) -->
                    <div class="p-6 space-y-3">
                        <div class="flex items-center justify-between text-xs text-slate-500">
                            <button type="button" onclick="document.getElementById('raw-json-{{ $secKey }}').classList.toggle('hidden')"
                                    class="text-xs font-semibold text-slate-600 hover:text-slate-900 underline flex items-center space-x-1">
                                <span>{ }</span>
                                <span>View / Edit Raw {{ $meta['name'] }} JSON</span>
                            </button>
                            <span class="text-[11px] text-slate-400">Advanced copy & structure editing</span>
                        </div>

                        <div id="raw-json-{{ $secKey }}" class="{{ in_array($secKey, ['hero', 'menu', 'gallery']) ? 'hidden' : '' }} space-y-3 pt-2">
                            <form action="{{ route('editor.updateSection', [$business, $secKey]) }}" method="POST">
                                @csrf
                                <div class="space-y-1">
                                    <div class="flex items-center justify-between text-xs text-slate-400">
                                        <span class="font-mono">JSON Configuration (Editable)</span>
                                        <span>Validate JSON formatting before saving</span>
                                    </div>
                                    <textarea name="section_json" rows="{{ min(18, max(6, count(explode("\n", json_encode($secData, JSON_PRETTY_PRINT))) + 1)) }}"
                                              class="w-full font-mono text-xs p-3.5 rounded-xl border border-slate-300 bg-slate-900 text-amber-300 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">{{ json_encode($secData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</textarea>
                                </div>

                                <div class="flex items-center justify-between pt-2">
                                    <span class="text-xs text-slate-400">Directly modify text, titles, dish photos, or categories</span>
                                    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs transition shadow-sm">
                                        💾 Save {{ $meta['name'] }} JSON Changes
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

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
