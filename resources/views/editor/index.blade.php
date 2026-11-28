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
                Grounded in <strong>{{ $confirmedFactsCount }} verified facts</strong>. Edit raw section JSON or ask AI to regenerate individual sections.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('editor.preview', $business) }}" target="_blank"
               class="px-4 py-2.5 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition">
                👁️ Preview Draft
            </a>

            <!-- Full Draft Generation Trigger -->
            <form action="{{ route('editor.generate', $business) }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="px-4 py-2.5 rounded-xl text-xs font-semibold bg-amber-500 hover:bg-amber-600 text-white shadow-sm transition">
                    ⚡ Regenerate Full Draft
                </button>
            </form>

            <!-- Final Publish Approval Button -->
            <form action="{{ route('publish', $business) }}" method="POST" class="inline"
                  onsubmit="return confirm('Publish this website snapshot to /sites/{{ $business->slug }}? It will be publicly viewable immediately.')">
                @csrf
                <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-md shadow-emerald-600/20 transition">
                    🚀 Approve & Publish Website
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
                    'menu' => ['name' => 'Menu & Offerings', 'icon' => '🍽️', 'desc' => 'Categorized menu items with prices, descriptions, and dietary badges.'],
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

                    <!-- JSON Editor Form -->
                    <div class="p-6 space-y-3">
                        <form action="{{ route('editor.updateSection', [$business, $secKey]) }}" method="POST">
                            @csrf
                            <div class="space-y-1">
                                <div class="flex items-center justify-between text-xs text-slate-400">
                                    <span class="font-mono">JSON Configuration (Editable)</span>
                                    <span>Validate JSON formatting before saving</span>
                                </div>
                                <textarea name="section_json" rows="{{ min(16, max(6, count(explode("\n", json_encode($secData, JSON_PRETTY_PRINT))) + 1)) }}"
                                          class="w-full font-mono text-xs p-3.5 rounded-xl border border-slate-300 bg-slate-900 text-amber-300 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">{{ json_encode($secData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</textarea>
                            </div>

                            <div class="flex items-center justify-between pt-2">
                                <span class="text-xs text-slate-400">Directly modify text, titles, or ordering</span>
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
@endsection
