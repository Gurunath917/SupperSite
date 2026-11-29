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
                Grounded in <strong>{{ $confirmedFactsCount }} verified facts</strong>. Customize themes, attach dish photos, and edit section JSON.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('editor.preview', $business) }}" target="_blank"
               class="px-4 py-2.5 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition flex items-center space-x-1.5">
                <span>👁️</span>
                <span>Live Preview</span>
            </a>

            <!-- Full Draft Generation Trigger -->
            <form action="{{ route('editor.generate', $business) }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="px-4 py-2.5 rounded-xl text-xs font-semibold bg-amber-500 hover:bg-amber-600 text-white shadow-sm transition flex items-center space-x-1.5">
                    <span>⚡</span>
                    <span>Regenerate Full Draft</span>
                </button>
            </form>

            <!-- Final Publish Approval Button -->
            <form action="{{ route('publish', $business) }}" method="POST" class="inline"
                  onsubmit="return confirm('Publish this website snapshot to /sites/{{ $business->slug }}? It will be publicly viewable immediately.')">
                @csrf
                <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-md shadow-emerald-600/20 transition flex items-center space-x-1.5">
                    <span>🚀</span>
                    <span>Approve & Publish Website</span>
                </button>
            </form>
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
                <span>Each section below is exposed as structured JSON for clean, compact customization.</span>
            </div>

            @php
                $sectionMeta = [
                    'hero' => ['name' => 'Hero Banner', 'icon' => '🌟', 'desc' => 'Main headline, badge, subheadline, and primary call-to-actions.'],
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

                        <!-- Regenerate with AI prompt toggle -->
                        <button type="button" onclick="document.getElementById('ai-box-{{ $secKey }}').classList.toggle('hidden')"
                                class="inline-flex items-center text-xs font-semibold px-3 py-1.5 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100 transition">
                            ⚡ AI Regenerate Section
                        </button>
                    </div>

                    <!-- AI Section Regeneration Collapsible Box -->
                    <div id="ai-box-{{ $secKey }}" class="hidden bg-amber-50/70 p-4 border-b border-amber-200 space-y-2">
                        <form action="{{ route('editor.regenerateSection', [$business, $secKey]) }}" method="POST" class="space-y-2">
                            @csrf
                            <label class="block text-xs font-bold text-amber-900">
                                Specific AI Instructions for {{ $meta['name'] }} (Optional):
                            </label>
                            <div class="flex gap-2">
                                <input type="text" name="instructions" placeholder="e.g. Make headline more warm and welcoming, emphasize family recipes"
                                       class="flex-1 px-3 py-2 text-xs rounded-lg border border-amber-300 focus:outline-none focus:ring-2 focus:ring-amber-500 bg-white">
                                <button type="submit" class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white font-semibold text-xs rounded-lg transition">
                                    Regenerate {{ $meta['name'] }}
                                </button>
                            </div>
                            <p class="text-[11px] text-amber-700">
                                Generation will receive strictly verified facts. Non-factual hallucinations are filtered out.
                            </p>
                        </form>
                    </div>

                    @if ($secKey === 'menu')
                        <!-- Dish Photo Attachment Helper & Image Tray -->
                        <div class="bg-amber-50/40 p-5 border-b border-amber-100 space-y-3">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                <div>
                                    <div class="flex items-center space-x-1.5 text-xs font-bold text-slate-800">
                                        <span>📷</span>
                                        <span>Attach Dish Photos to Menu Items</span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 mt-0.5">
                                        Click <strong>Copy URL</strong> on any photo below, then set <code class="bg-white px-1 py-0.5 rounded border border-amber-200 text-amber-800">"image": "..."</code> inside the menu JSON dish items.
                                    </p>
                                </div>
                                <a href="{{ route('businesses.show', $business) }}" class="text-[11px] text-amber-700 font-semibold hover:underline">
                                    + Upload More Photos in Sources &rarr;
                                </a>
                            </div>

                            @if ($galleryImages->isNotEmpty())
                                <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 gap-3 pt-1">
                                    @foreach ($galleryImages as $img)
                                        <div class="bg-white rounded-xl border border-amber-200/80 p-2 space-y-1.5 shadow-2xs group">
                                            <div class="w-full h-20 rounded-lg overflow-hidden bg-slate-100 relative">
                                                <img src="{{ $img->public_url }}" alt="{{ $img->title }}" class="w-full h-full object-cover">
                                            </div>
                                            <div class="text-[11px] font-medium text-slate-800 truncate" title="{{ $img->title }}">
                                                {{ $img->title ?: 'Dish Photo' }}
                                            </div>
                                            <button type="button"
                                                    onclick="copyPhotoUrl('{{ $img->public_url }}', this)"
                                                    class="w-full py-1 text-[10px] font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 rounded transition flex items-center justify-center space-x-1">
                                                <span>📋</span>
                                                <span>Copy URL</span>
                                            </button>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="p-3 bg-white rounded-xl border border-dashed border-amber-200 text-center text-xs text-slate-500">
                                    No photos uploaded yet. Upload JPG/PNG files in <a href="{{ route('businesses.show', $business) }}" class="text-amber-700 font-semibold underline">Sources Hub</a> to assign photos to your dishes and gallery!
                                </div>
                            @endif
                        </div>
                    @endif

                    <!-- JSON Editor Form -->
                    <div class="p-6 space-y-3">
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
                                    💾 Save {{ $meta['name'] }} Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

</div>

<script>
function copyPhotoUrl(url, btn) {
    navigator.clipboard.writeText(url).then(function() {
        const origText = btn.innerHTML;
        btn.innerHTML = '<span>✓</span> <span>Copied!</span>';
        btn.classList.remove('bg-slate-100', 'text-slate-700');
        btn.classList.add('bg-emerald-600', 'text-white');
        setTimeout(function() {
            btn.innerHTML = origText;
            btn.classList.remove('bg-emerald-600', 'text-white');
            btn.classList.add('bg-slate-100', 'text-slate-700');
        }, 1800);
    }).catch(function(err) {
        prompt('Copy Image URL:', url);
    });
}
</script>
@endsection