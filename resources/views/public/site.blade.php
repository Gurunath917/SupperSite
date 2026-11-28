<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $bizName = $businessData['name'] ?? ($business->name ?? 'Restaurant');
        $bizCity = $businessData['city'] ?? ($business->city ?? '');
        $hero = $sections['hero'] ?? [];
        $about = $sections['about'] ?? [];
        $menu = $sections['menu'] ?? [];
        $hoursLoc = $sections['hours_location'] ?? [];
        $gallery = $sections['gallery'] ?? [];
        $contact = $sections['contact'] ?? [];
    @endphp
    <title>{{ e($bizName) }} · {{ e($bizCity) }} | Official Website</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        amber: {
                            50: '#fffbeb',
                            100: '#fef3c7',
                            200: '#fde68a',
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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500;1,600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .font-serif-title { font-family: 'Playfair Display', serif; }
    </style>
</head>
<body class="bg-amber-50/30 text-slate-800 antialiased selection:bg-amber-200">

    @if (!empty($isPreview))
        <!-- Draft Preview Mode Header -->
        <div class="bg-slate-900 text-white px-4 py-2.5 text-xs flex items-center justify-between sticky top-0 z-50 shadow-md">
            <div class="flex items-center space-x-2">
                <span class="w-2.5 h-2.5 rounded-full bg-amber-400 animate-ping"></span>
                <span class="font-bold tracking-wider uppercase text-amber-300">Draft Preview Mode</span>
                <span class="hidden sm:inline text-slate-400">· Edits here are uncommitted until published</span>
            </div>
            <div class="flex items-center space-x-3">
                <a href="{{ route('editor.index', $business) }}" class="underline hover:text-amber-300">
                    &larr; Back to Editor
                </a>
                <form action="{{ route('publish', $business) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="px-3 py-1 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-lg shadow-sm transition">
                        Publish Now &rarr;
                    </button>
                </form>
            </div>
        </div>
    @endif

    <!-- Top Navigation -->
    <header class="bg-white/90 backdrop-blur-md border-b border-amber-900/10 sticky {{ !empty($isPreview) ? 'top-10' : 'top-0' }} z-40">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-20 flex items-center justify-between">
            <a href="#hero" class="flex flex-col">
                <span class="font-serif-title text-2xl font-bold text-slate-900 tracking-tight">{{ e($bizName) }}</span>
                <span class="text-[11px] uppercase tracking-widest text-amber-700 font-semibold">{{ e($bizCity) }}</span>
            </a>

            <nav class="hidden md:flex items-center space-x-8 text-sm font-medium text-slate-700">
                <a href="#about" class="hover:text-amber-700 transition">About</a>
                <a href="#menu" class="hover:text-amber-700 transition">Menu</a>
                <a href="#hours" class="hover:text-amber-700 transition">Hours & Location</a>
                @if (!empty($gallery['images']))
                    <a href="#gallery" class="hover:text-amber-700 transition">Gallery</a>
                @endif
                <a href="#contact" class="hover:text-amber-700 transition">Contact</a>
            </nav>

            <div class="flex items-center space-x-3">
                @if (!empty($hoursLoc['phone']))
                    <a href="tel:{{ e(preg_replace('/[^0-9+]/', '', $hoursLoc['phone'])) }}"
                       class="inline-flex items-center px-4 py-2 rounded-full bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shadow-sm transition">
                        <svg class="w-3.5 h-3.5 mr-1.5" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M2 3a1 1 0 011-1h2.153a1 1 0 01.986.836l.74 4.435a1 1 0 01-.54 1.06l-1.548.773a11.037 11.037 0 006.105 6.105l.774-1.548a1 1 0 011.059-.54l4.435.74a1 1 0 01.836.986V17a1 1 0 01-1 1h-2C7.82 18 2 12.18 2 4V3z"></path>
                        </svg>
                        {{ e($hoursLoc['phone']) }}
                    </a>
                @else
                    <a href="#contact" class="px-4 py-2 rounded-full bg-amber-600 text-white text-xs font-semibold hover:bg-amber-700 transition">
                        Visit Us
                    </a>
                @endif
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section id="hero" class="relative overflow-hidden bg-gradient-to-b from-amber-900/90 to-amber-950 text-white py-24 md:py-32">
        <div class="max-w-4xl mx-auto px-4 text-center space-y-6 relative z-10">
            @if (!empty($hero['badge']))
                <div class="inline-block px-4 py-1.5 rounded-full bg-amber-500/20 border border-amber-400/30 text-amber-200 text-xs font-semibold uppercase tracking-widest">
                    {{ e($hero['badge']) }}
                </div>
            @endif

            <h1 class="font-serif-title text-4xl sm:text-6xl md:text-7xl font-bold tracking-tight text-white leading-tight">
                {{ e($hero['headline'] ?? $bizName) }}
            </h1>

            <p class="text-lg md:text-2xl text-amber-100/90 font-light max-w-2xl mx-auto leading-relaxed">
                {{ e($hero['subheadline'] ?? '') }}
            </p>

            <div class="flex flex-wrap justify-center gap-4 pt-4">
                <a href="{{ e($hero['cta_primary_link'] ?? '#menu') }}"
                   class="px-8 py-3.5 rounded-full bg-amber-500 hover:bg-amber-600 text-amber-950 font-bold text-sm transition shadow-lg shadow-black/20">
                    {{ e($hero['cta_primary_text'] ?? 'View Our Menu') }}
                </a>
                <a href="{{ e($hero['cta_secondary_link'] ?? '#hours') }}"
                   class="px-8 py-3.5 rounded-full bg-white/10 hover:bg-white/20 border border-white/20 text-white font-semibold text-sm transition backdrop-blur-sm">
                    {{ e($hero['cta_secondary_text'] ?? 'Hours & Location') }}
                </a>
            </div>
        </div>

        <!-- Subtle warm overlay gradient -->
        <div class="absolute inset-0 bg-radial-gradient from-transparent via-black/40 to-black/80 pointer-events-none"></div>
    </section>

    <!-- About Section -->
    <section id="about" class="py-20 bg-white">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 space-y-10">
            <div class="text-center space-y-2">
                <span class="text-xs uppercase tracking-widest text-amber-600 font-bold">Welcome</span>
                <h2 class="font-serif-title text-3xl md:text-4xl font-bold text-slate-900">{{ e($about['title'] ?? 'Our Story') }}</h2>
                @if (!empty($about['tagline']))
                    <p class="text-amber-800 text-sm font-medium italic font-serif-title">{{ e($about['tagline']) }}</p>
                @endif
            </div>

            <div class="prose prose-lg text-slate-600 max-w-none text-center leading-relaxed font-light">
                <p>{{ e($about['story'] ?? '') }}</p>
            </div>

            @if (!empty($about['highlights']) && is_array($about['highlights']))
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 pt-4 text-center">
                    @foreach ($about['highlights'] as $hl)
                        <div class="p-6 rounded-2xl bg-amber-50/50 border border-amber-100 space-y-2">
                            <span class="text-2xl">✨</span>
                            <div class="text-sm font-semibold text-slate-800">{{ e($hl) }}</div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <!-- Menu Section -->
    <section id="menu" class="py-20 bg-amber-50/40 border-y border-amber-900/10">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 space-y-12">
            <div class="text-center space-y-2">
                <span class="text-xs uppercase tracking-widest text-amber-700 font-bold">Culinary Offerings</span>
                <h2 class="font-serif-title text-3xl md:text-4xl font-bold text-slate-900">{{ e($menu['title'] ?? 'Our Menu') }}</h2>
                <p class="text-sm text-slate-500 max-w-xl mx-auto">{{ e($menu['description'] ?? 'Crafted fresh daily using verified, high-quality ingredients.') }}</p>
            </div>

            @if (!empty($menu['categories']) && is_array($menu['categories']))
                <div class="space-y-12">
                    @foreach ($menu['categories'] as $cat)
                        <div class="space-y-6">
                            <div class="border-b border-amber-200/80 pb-2 flex items-center justify-between">
                                <h3 class="font-serif-title text-2xl font-bold text-amber-900">
                                    {{ e($cat['category_name'] ?? 'Specialties') }}
                                </h3>
                                <span class="text-xs text-amber-700 font-medium italic">Fresh to order</span>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                @foreach ($cat['items'] ?? [] as $item)
                                    <div class="bg-white p-5 rounded-2xl border border-amber-100 shadow-sm hover:shadow-md transition space-y-2">
                                        <div class="flex items-start justify-between gap-4">
                                            <h4 class="font-bold text-base text-slate-900">{{ e($item['name'] ?? '') }}</h4>
                                            @if (!empty($item['price']))
                                                <span class="font-bold text-amber-700 text-sm whitespace-nowrap bg-amber-50 px-2.5 py-1 rounded-lg border border-amber-200">
                                                    {{ e($item['price']) }}
                                                </span>
                                            @endif
                                        </div>

                                        @if (!empty($item['description']))
                                            <p class="text-xs text-slate-500 leading-relaxed">{{ e($item['description']) }}</p>
                                        @endif

                                        @if (!empty($item['dietary']) && is_array($item['dietary']))
                                            <div class="flex flex-wrap gap-1.5 pt-1">
                                                @foreach ($item['dietary'] as $tag)
                                                    <span class="inline-flex text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                        {{ e($tag) }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-8 text-slate-400 text-sm">
                    Contact us directly for our complete seasonal menu.
                </div>
            @endif
        </div>
    </section>

    <!-- Hours & Location Section -->
    <section id="hours" class="py-20 bg-white">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 space-y-12">
            <div class="text-center space-y-2">
                <span class="text-xs uppercase tracking-widest text-amber-600 font-bold">Visit Us</span>
                <h2 class="font-serif-title text-3xl md:text-4xl font-bold text-slate-900">{{ e($hoursLoc['title'] ?? 'Hours & Location') }}</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-stretch">
                <!-- Location Details -->
                <div class="bg-amber-50/50 p-8 rounded-3xl border border-amber-100 space-y-6 flex flex-col justify-between">
                    <div class="space-y-4">
                        <div class="flex items-start space-x-4">
                            <span class="text-2xl text-amber-600">📍</span>
                            <div>
                                <h3 class="font-bold text-sm text-slate-900 uppercase tracking-wider">Address</h3>
                                <p class="text-sm text-slate-700 mt-1 leading-relaxed">{{ e($hoursLoc['address'] ?? $bizCity) }}</p>
                                @if (!empty($hoursLoc['directions_note']))
                                    <p class="text-xs text-slate-400 mt-1">{{ e($hoursLoc['directions_note']) }}</p>
                                @endif
                            </div>
                        </div>

                        @if (!empty($hoursLoc['phone']))
                            <div class="flex items-start space-x-4">
                                <span class="text-2xl text-amber-600">📞</span>
                                <div>
                                    <h3 class="font-bold text-sm text-slate-900 uppercase tracking-wider">Telephone</h3>
                                    <a href="tel:{{ e(preg_replace('/[^0-9+]/', '', $hoursLoc['phone'])) }}" class="text-sm text-amber-700 font-semibold hover:underline">
                                        {{ e($hoursLoc['phone']) }}
                                    </a>
                                </div>
                            </div>
                        @endif

                        @if (!empty($hoursLoc['email']))
                            <div class="flex items-start space-x-4">
                                <span class="text-2xl text-amber-600">✉️</span>
                                <div>
                                    <h3 class="font-bold text-sm text-slate-900 uppercase tracking-wider">Email</h3>
                                    <a href="mailto:{{ e($hoursLoc['email']) }}" class="text-sm text-amber-700 hover:underline">
                                        {{ e($hoursLoc['email']) }}
                                    </a>
                                </div>
                            </div>
                        @endif
                    </div>

                    @if (!empty($hoursLoc['address']))
                        <a href="https://maps.google.com/?q={{ urlencode($bizName . ' ' . $hoursLoc['address']) }}" target="_blank"
                           class="inline-flex items-center justify-center px-6 py-3 rounded-xl bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 transition">
                            Get Directions on Google Maps &rarr;
                        </a>
                    @endif
                </div>

                <!-- Hours Schedule -->
                <div class="bg-amber-50/50 p-8 rounded-3xl border border-amber-100 space-y-6">
                    <div class="flex items-start space-x-4">
                        <span class="text-2xl text-amber-600">🕒</span>
                        <div class="w-full">
                            <h3 class="font-bold text-sm text-slate-900 uppercase tracking-wider">Opening Hours</h3>
                            <div class="mt-3 p-4 bg-white rounded-2xl border border-amber-100 text-sm font-medium text-slate-800 whitespace-pre-line leading-relaxed">
                                {{ e($hoursLoc['hours'] ?? 'Please contact us for operating hours.') }}
                            </div>
                            <p class="text-xs text-slate-400 mt-3">
                                Hours verified from owner confirmation. Holiday hours may vary.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Photo Gallery (if images present) -->
    @if (!empty($gallery['images']) && is_array($gallery['images']))
        <section id="gallery" class="py-20 bg-amber-50/30 border-t border-amber-900/10">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 space-y-10">
                <div class="text-center space-y-2">
                    <span class="text-xs uppercase tracking-widest text-amber-700 font-bold">Atmosphere</span>
                    <h2 class="font-serif-title text-3xl md:text-4xl font-bold text-slate-900">{{ e($gallery['title'] ?? 'Photo Gallery') }}</h2>
                    <p class="text-sm text-slate-500">{{ e($gallery['subtitle'] ?? 'A glimpse into our kitchen and dining experience.') }}</p>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                    @foreach ($gallery['images'] as $img)
                        <div class="group relative overflow-hidden rounded-2xl aspect-square bg-slate-100 border border-amber-100 shadow-sm">
                            <img src="{{ e($img['url']) }}" alt="{{ e($img['caption'] ?? $bizName) }}"
                                 class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                            @if (!empty($img['caption']))
                                <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition p-3 flex items-end">
                                    <span class="text-white text-xs font-medium">{{ e($img['caption']) }}</span>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- Contact & Reservation CTA Section -->
    <section id="contact" class="py-20 bg-gradient-to-br from-amber-900 to-amber-950 text-white">
        <div class="max-w-4xl mx-auto px-4 text-center space-y-8">
            <div class="space-y-3">
                <span class="text-xs uppercase tracking-widest text-amber-400 font-bold">Reserve & Inquire</span>
                <h2 class="font-serif-title text-3xl md:text-5xl font-bold">{{ e($contact['title'] ?? 'Book Your Table') }}</h2>
                <p class="text-amber-100/90 text-sm md:text-base max-w-xl mx-auto font-light leading-relaxed">
                    {{ e($contact['message'] ?? 'We look forward to welcoming you. For reservations, catering, or private bookings, please get in touch.') }}
                </p>
            </div>

            <div class="flex flex-wrap justify-center gap-4">
                @if (!empty($hoursLoc['phone']))
                    <a href="tel:{{ e(preg_replace('/[^0-9+]/', '', $hoursLoc['phone'])) }}"
                       class="px-8 py-4 rounded-full bg-amber-500 hover:bg-amber-600 text-amber-950 font-bold text-sm shadow-xl transition flex items-center space-x-2">
                        <span>📞</span>
                        <span>Call to Reserve: {{ e($hoursLoc['phone']) }}</span>
                    </a>
                @endif
                @if (!empty($hoursLoc['email']))
                    <a href="mailto:{{ e($hoursLoc['email']) }}"
                       class="px-8 py-4 rounded-full bg-white/10 hover:bg-white/20 border border-white/20 text-white font-semibold text-sm transition">
                        Email Us: {{ e($hoursLoc['email']) }}
                    </a>
                @endif
            </div>
        </div>
    </section>

    <!-- Public Footer -->
    <footer class="bg-amber-950 border-t border-white/10 text-amber-200/60 py-8 text-xs">
        <div class="max-w-6xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div>
                &copy; {{ date('Y') }} {{ e($bizName) }}. All rights reserved.
            </div>
            <div class="flex items-center space-x-2 text-slate-400">
                <span>Verified Snapshot · Powered by</span>
                <a href="{{ route('home') }}" class="font-semibold text-amber-400 hover:underline">SupperSite AI</a>
                @if (!empty($publishedAt))
                    <span>· Published {{ \Carbon\Carbon::parse($publishedAt)->format('M j, Y') }}</span>
                @endif
            </div>
        </div>
    </footer>

</body>
</html>
