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

        // Active color theme fallback
        $activeTheme = !empty($theme) ? $theme : \App\Services\WebsiteGeneratorService::getAvailableThemes()['warm_tuscan'];
        $isDark = !empty($activeTheme['is_dark']);
        $primaryColor = $activeTheme['primary_color'] ?? '#d97706';
        $primaryDark = $activeTheme['primary_dark'] ?? '#92400e';
        $accentColor = $activeTheme['accent_color'] ?? '#ea580c';
        $bgColor = $activeTheme['background_color'] ?? '#fffdfa';
        $cardBg = $activeTheme['card_bg'] ?? '#ffffff';
        $darkSec = $activeTheme['dark_section'] ?? '#451a03';
        $textColor = $activeTheme['text_color'] ?? ($isDark ? '#f8fafc' : '#1e293b');
        $mutedColor = $activeTheme['muted_text'] ?? ($isDark ? '#94a3b8' : '#64748b');
        $borderColor = $activeTheme['border_color'] ?? 'rgba(0,0,0,0.08)';
        $badgeBg = $activeTheme['badge_color'] ?? '#fef3c7';
        $badgeText = $activeTheme['badge_text'] ?? '#92400e';
        $headingFont = $activeTheme['font_heading'] ?? 'Playfair Display, Georgia, serif';
        $bodyFont = $activeTheme['font_body'] ?? 'Inter, system-ui, sans-serif';

        $cleanPhone = !empty($hoursLoc['phone']) ? preg_replace('/[^0-9+]/', '', $hoursLoc['phone']) : '';
    @endphp

    <title>{{ html_entity_decode($bizName, ENT_QUOTES | ENT_HTML5, 'UTF-8') }} · {{ html_entity_decode($bizCity, ENT_QUOTES | ENT_HTML5, 'UTF-8') }} | Official Website</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        theme: {
                            primary: 'var(--theme-primary)',
                            'primary-dark': 'var(--theme-primary-dark)',
                            accent: 'var(--theme-accent)',
                            bg: 'var(--theme-bg)',
                            card: 'var(--theme-card-bg)',
                            dark: 'var(--theme-dark-sec)',
                            text: 'var(--theme-text)',
                            muted: 'var(--theme-muted)',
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
        :root {
            --theme-primary: {{ $primaryColor }};
            --theme-primary-dark: {{ $primaryDark }};
            --theme-accent: {{ $accentColor }};
            --theme-bg: {{ $bgColor }};
            --theme-card-bg: {{ $cardBg }};
            --theme-dark-sec: {{ $darkSec }};
            --theme-text: {{ $textColor }};
            --theme-muted: {{ $mutedColor }};
            --theme-border: {{ $borderColor }};
            --theme-badge-bg: {{ $badgeBg }};
            --theme-badge-text: {{ $badgeText }};
        }
        body {
            font-family: {{ $bodyFont }};
            background-color: var(--theme-bg);
            color: var(--theme-text);
        }
        .font-serif-title {
            font-family: {{ $headingFont }};
        }
        .btn-primary {
            background-color: var(--theme-primary);
            color: #ffffff;
            transition: all 0.2s ease;
        }
        .btn-primary:hover {
            filter: brightness(0.9);
            transform: translateY(-1px);
        }
        .theme-card {
            background-color: var(--theme-card-bg);
            border-color: var(--theme-border);
        }
        .dish-card {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .dish-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.08);
        }

        /* Printable Booking Confirmation Receipt */
        @media print {
            body * {
                visibility: hidden !important;
            }
            #booking-receipt-card, #booking-receipt-card * {
                visibility: visible !important;
            }
            #booking-receipt-card {
                position: fixed !important;
                left: 0 !important;
                top: 0 !important;
                width: 100% !important;
                max-width: 600px !important;
                margin: 0 auto !important;
                border: 2px dashed #92400e !important;
                box-shadow: none !important;
                background: #ffffff !important;
                color: #0f172a !important;
                padding: 24px !important;
                border-radius: 16px !important;
            }
            #reservation-modal {
                position: static !important;
                background: none !important;
                padding: 0 !important;
            }
        }
    </style>
</head>
<body class="antialiased selection:bg-amber-300 selection:text-slate-900 min-h-screen flex flex-col {{ $isDark ? 'dark bg-slate-950 text-slate-100' : '' }}">

    <!-- Accessible Skip to Menu Link -->
    <a href="#menu" class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-50 focus:px-4 focus:py-2.5 focus:bg-amber-400 focus:text-slate-950 focus:font-bold focus:rounded-xl focus:shadow-2xl focus:outline-none focus:ring-2 focus:ring-amber-300">
        Skip to menu
    </a>

    @if (!empty($isPreview))
        <!-- Draft Preview Mode Top Banner -->
        <div class="bg-slate-900 text-white px-4 py-2.5 text-xs flex items-center justify-between sticky top-0 z-50 shadow-md">
            <div class="flex items-center space-x-2">
                <span class="w-2.5 h-2.5 rounded-full bg-amber-400 animate-ping"></span>
                <span class="font-bold tracking-wider uppercase text-amber-300">Draft Preview Mode</span>
                <span class="hidden sm:inline text-slate-400">· Theme: <strong>{{ $activeTheme['name'] }}</strong></span>
            </div>
            <div class="flex items-center space-x-3">
                <a href="{{ route('editor.index', $business) }}" class="underline hover:text-amber-300 flex items-center space-x-1">
                    <span>&larr;</span>
                    <span>Back to Editor</span>
                </a>
                <form action="{{ route('publish', $business) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="px-3 py-1 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-lg shadow-sm transition">
                        Publish Live &rarr;
                    </button>
                </form>
            </div>
        </div>
    @endif

    @php
        $explicitBookingUrl = $hero['booking_url'] ?? ($contact['booking_url'] ?? ($contact['reservation_url'] ?? null));
        $hasBookingSystem = !empty($explicitBookingUrl) || !empty($cleanPhone);
    @endphp

    <!-- Top Sticky Navigation Bar -->
    <header role="banner" id="main-nav" class="sticky {{ !empty($isPreview) ? 'top-10' : 'top-0' }} z-40 backdrop-blur-md transition-all duration-300 border-b border-amber-500/20 bg-slate-950/70 text-white shadow-lg">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-20 flex items-center justify-between">
            <!-- Brand & Live Open Status Pill -->
            <a href="#hero" class="flex flex-col group focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400 focus-visible:rounded-lg p-1" aria-label="{{ html_entity_decode($bizName, ENT_QUOTES | ENT_HTML5, 'UTF-8') }} Home">
                <div class="flex items-center space-x-2.5">
                    <span class="font-serif-title text-2xl font-bold tracking-tight text-[#fffdfa] group-hover:text-amber-300 transition">
                        {{ html_entity_decode($bizName, ENT_QUOTES | ENT_HTML5, 'UTF-8') }}
                    </span>
                    <!-- Dynamic Live Status Pill -->
                    <span id="live-status-pill" class="hidden sm:inline-flex items-center space-x-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-950/80 text-emerald-300 border border-emerald-500/40 shadow-2xs">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span id="live-status-text">Open Now</span>
                    </span>
                </div>
                @if (!empty($bizCity))
                    <span class="text-[11px] uppercase tracking-widest font-semibold text-amber-400/90">
                        {{ html_entity_decode($bizCity, ENT_QUOTES | ENT_HTML5, 'UTF-8') }}
                    </span>
                @endif
            </a>

            <!-- Desktop Nav Links -->
            <nav class="hidden md:flex items-center space-x-8 text-sm font-medium text-slate-200" aria-label="Primary Navigation">
                <a href="#about" class="hover:text-amber-400 transition focus:outline-none focus-visible:text-amber-400">About</a>
                <a href="#menu" class="hover:text-amber-400 transition focus:outline-none focus-visible:text-amber-400">Menu</a>
                <a href="#hours" class="hover:text-amber-400 transition focus:outline-none focus-visible:text-amber-400">Hours & Location</a>
                @if (!empty($gallery['images']))
                    <a href="#gallery" class="hover:text-amber-400 transition focus:outline-none focus-visible:text-amber-400">Gallery</a>
                @endif
                <a href="#contact" class="hover:text-amber-400 transition focus:outline-none focus-visible:text-amber-400">Contact</a>
            </nav>

            <!-- Actions: Book Table / Contact Us & Phone -->
            <div class="hidden sm:flex items-center space-x-3">
                @if ($hasBookingSystem)
                    @if (!empty($explicitBookingUrl))
                        <a href="{{ e($explicitBookingUrl) }}" target="_blank" rel="noopener noreferrer"
                           class="px-4 py-2 rounded-full text-xs font-bold text-slate-950 shadow-sm transition hover:shadow-amber-500/20 hover:scale-105 active:scale-95 flex items-center space-x-1.5 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400"
                           style="background: linear-gradient(135deg, #f59e0b 0%, #d4af37 100%);">
                            <span aria-hidden="true">📅</span>
                            <span>Book a Table</span>
                        </a>
                    @else
                        <button type="button" onclick="openReservationModal()"
                                class="px-4 py-2 rounded-full text-xs font-bold text-slate-950 shadow-sm transition hover:shadow-amber-500/20 hover:scale-105 active:scale-95 flex items-center space-x-1.5 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400"
                                style="background: linear-gradient(135deg, #f59e0b 0%, #d4af37 100%);">
                            <span aria-hidden="true">📅</span>
                            <span>Book a Table</span>
                        </button>
                    @endif
                @else
                    <a href="#contact"
                       class="px-4 py-2 rounded-full text-xs font-bold text-slate-950 shadow-sm transition hover:shadow-amber-500/20 hover:scale-105 active:scale-95 flex items-center space-x-1.5 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400"
                       style="background: linear-gradient(135deg, #f59e0b 0%, #d4af37 100%);">
                        <span aria-hidden="true">✉️</span>
                        <span>Contact Us</span>
                    </a>
                @endif

                @if (!empty($cleanPhone))
                    <a href="tel:{{ e($cleanPhone) }}"
                       class="inline-flex items-center px-3.5 py-2 rounded-full text-xs font-semibold border border-amber-400/30 bg-black/40 text-amber-300 hover:bg-black/60 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400"
                       title="Call {{ e($hoursLoc['phone']) }}">
                        <svg class="w-3.5 h-3.5 mr-1" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path d="M2 3a1 1 0 011-1h2.153a1 1 0 01.986.836l.74 4.435a1 1 0 01-.54 1.06l-1.548.773a11.037 11.037 0 006.105 6.105l.774-1.548a1 1 0 011.059-.54l4.435.74a1 1 0 01.836.986V17a1 1 0 01-1 1h-2C7.82 18 2 12.18 2 4V3z"></path>
                        </svg>
                        <span class="hidden lg:inline">{{ e($hoursLoc['phone']) }}</span>
                        <span class="lg:hidden">Call</span>
                    </a>
                @endif
            </div>

            <!-- Mobile Hamburger Toggle -->
            <button type="button" id="hamburger-btn" onclick="toggleMobileMenu()"
                    class="md:hidden p-2 rounded-xl text-slate-300 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400"
                    aria-expanded="false" aria-controls="mobile-menu" aria-label="Toggle navigation menu">
                <svg id="hamburger-icon" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                </svg>
                <svg id="close-icon" class="w-6 h-6 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        <!-- Mobile Drawer Navigation -->
        <div id="mobile-menu" class="hidden md:hidden px-4 pt-2 pb-6 space-y-3 border-t border-slate-800 bg-slate-950 text-slate-200">
            <a href="#about" onclick="toggleMobileMenu()" class="block py-2.5 text-sm font-semibold hover:text-amber-400 border-b border-slate-800 focus:outline-none focus-visible:text-amber-400">About Our Kitchen</a>
            <a href="#menu" onclick="toggleMobileMenu()" class="block py-2.5 text-sm font-semibold hover:text-amber-400 border-b border-slate-800 focus:outline-none focus-visible:text-amber-400">Menu & Offerings</a>
            <a href="#hours" onclick="toggleMobileMenu()" class="block py-2.5 text-sm font-semibold hover:text-amber-400 border-b border-slate-800 focus:outline-none focus-visible:text-amber-400">Hours & Directions</a>
            @if (!empty($gallery['images']))
                <a href="#gallery" onclick="toggleMobileMenu()" class="block py-2.5 text-sm font-semibold hover:text-amber-400 border-b border-slate-800 focus:outline-none focus-visible:text-amber-400">Photo Gallery</a>
            @endif
            <a href="#contact" onclick="toggleMobileMenu()" class="block py-2.5 text-sm font-semibold hover:text-amber-400 focus:outline-none focus-visible:text-amber-400">Contact & Reservations</a>

            <div class="pt-2 flex flex-col gap-2">
                @if ($hasBookingSystem)
                    @if (!empty($explicitBookingUrl))
                        <a href="{{ e($explicitBookingUrl) }}" target="_blank" rel="noopener noreferrer"
                           class="w-full py-3 rounded-xl text-xs font-bold text-slate-950 shadow-sm flex items-center justify-center space-x-1.5"
                           style="background: linear-gradient(135deg, #f59e0b 0%, #d4af37 100%);">
                            <span aria-hidden="true">📅</span>
                            <span>Book a Table</span>
                        </a>
                    @else
                        <button type="button" onclick="toggleMobileMenu(); openReservationModal();"
                                class="w-full py-3 rounded-xl text-xs font-bold text-slate-950 shadow-sm flex items-center justify-center space-x-1.5"
                                style="background: linear-gradient(135deg, #f59e0b 0%, #d4af37 100%);">
                            <span aria-hidden="true">📅</span>
                            <span>Book a Table</span>
                        </button>
                    @endif
                @else
                    <a href="#contact" onclick="toggleMobileMenu()"
                       class="w-full py-3 rounded-xl text-xs font-bold text-slate-950 shadow-sm flex items-center justify-center space-x-1.5"
                       style="background: linear-gradient(135deg, #f59e0b 0%, #d4af37 100%);">
                        <span aria-hidden="true">✉️</span>
                        <span>Contact Us</span>
                    </a>
                @endif

                @if (!empty($cleanPhone))
                    <a href="tel:{{ e($cleanPhone) }}"
                       class="w-full py-3 rounded-xl text-xs font-bold text-center bg-slate-900 border border-slate-700 text-slate-200 flex items-center justify-center space-x-1.5">
                        <span aria-hidden="true">📞</span>
                        <span>Call Us: {{ e($hoursLoc['phone']) }}</span>
                    </a>
                @endif
            </div>
        </div>
    </header>

    <!-- Optimized Restaurant Hero Section (Premium Modern Aesthetic) -->
    @php
        $heroBg = $hero['background_image'] ?? ($hero['hero_image'] ?? ($gallery['images'][0]['url'] ?? null));
        $verifiedCuisine = !empty($verifiedFacts['cuisine']) ? $verifiedFacts['cuisine'] : (!empty($hero['cuisine_badge']) ? $hero['cuisine_badge'] : (!empty($businessData['category']) ? $businessData['category'] : null));
        $verifiedCity = !empty($verifiedFacts['city']) ? $verifiedFacts['city'] : (!empty($hero['city_badge']) ? $hero['city_badge'] : (!empty($businessData['city']) ? $businessData['city'] : null));
    @endphp

    <section id="hero" role="region" aria-labelledby="hero-heading"
             class="relative overflow-hidden min-h-[82vh] sm:min-h-[86vh] md:min-h-[90vh] flex items-center justify-center text-white py-20 sm:py-28 md:py-36 px-4"
             style="background-color: #080a10;">

        @if (!empty($heroBg))
            <!-- Responsive Owner Uploaded Photo with Modern WebP Picture Tag -->
            <picture class="absolute inset-0 z-0 overflow-hidden pointer-events-none">
                <source srcset="{{ e($heroBg) }}" type="image/webp">
                <img src="{{ e($heroBg) }}"
                     alt="{{ html_entity_decode($bizName, ENT_QUOTES | ENT_HTML5, 'UTF-8') }} ambiance"
                     fetchpriority="high"
                     loading="eager"
                     decoding="async"
                     class="w-full h-full object-cover object-center transform scale-100 filter contrast-[1.08] saturate-[1.15] brightness-[0.98] transition-transform duration-700">
            </picture>
            <!-- Crystal-Clear Cinematic Overlay: Clear Midsection to Showcase Food Details with Balanced Vignette -->
            <div class="absolute inset-0 z-[1] pointer-events-none"
                 style="background: linear-gradient(180deg, rgba(8, 10, 16, 0.62) 0%, rgba(8, 10, 16, 0.26) 32%, rgba(8, 10, 16, 0.30) 65%, rgba(8, 10, 16, 0.88) 100%);"></div>
            <div class="absolute inset-0 z-[2] pointer-events-none"
                 style="background: radial-gradient(ellipse at center, transparent 38%, rgba(8, 10, 16, 0.52) 100%);"></div>
            <div class="absolute inset-0 z-[3] pointer-events-none"
                 style="background: radial-gradient(circle at 50% 36%, rgba(245, 158, 11, 0.08) 0%, transparent 60%);"></div>
        @else
            <!-- Ambient Dark Gold & Charcoal Palette Fallback -->
            <div class="absolute inset-0 z-0 pointer-events-none"
                 style="background: radial-gradient(circle at 50% 25%, rgba(212, 175, 55, 0.16) 0%, rgba(8, 10, 16, 0.95) 75%, #050608 100%);"></div>
        @endif

        <!-- Main Hero Content Container (Optimized for Mobile, Tablet, and Desktop) -->
        <div class="max-w-4xl mx-auto text-center space-y-6 sm:space-y-8 relative z-10">

            <!-- Optional Verified Badges (Cuisine & City displayed ONLY when verified, or custom badge) -->
            @if (!empty($verifiedCuisine) || !empty($verifiedCity) || !empty($hero['badge']))
                <div class="flex flex-wrap items-center justify-center gap-2.5 sm:gap-3" aria-label="Verified restaurant tags">
                    @if (!empty($verifiedCuisine))
                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-[11px] sm:text-xs font-semibold uppercase tracking-wider bg-black/65 border border-amber-400/40 text-amber-300 backdrop-blur-md shadow-md">
                            <span aria-hidden="true">🍽️</span>
                            <span>{{ html_entity_decode($verifiedCuisine, ENT_QUOTES | ENT_HTML5, 'UTF-8') }}</span>
                        </span>
                    @endif
                    @if (!empty($verifiedCity))
                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-[11px] sm:text-xs font-semibold uppercase tracking-wider bg-black/65 border border-amber-400/40 text-amber-300 backdrop-blur-md shadow-md">
                            <span aria-hidden="true">📍</span>
                            <span>{{ html_entity_decode($verifiedCity, ENT_QUOTES | ENT_HTML5, 'UTF-8') }}</span>
                        </span>
                    @endif
                    @if (!empty($hero['badge']) && (empty($verifiedCuisine) || !str_contains($hero['badge'], $verifiedCuisine)))
                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-[11px] sm:text-xs font-semibold uppercase tracking-wider bg-black/65 border border-amber-400/40 text-amber-300 backdrop-blur-md shadow-md">
                            <span aria-hidden="true">✨</span>
                            <span>{{ html_entity_decode($hero['badge'], ENT_QUOTES | ENT_HTML5, 'UTF-8') }}</span>
                        </span>
                    @endif
                </div>
            @endif

            <!-- Primary Restaurant H1 (Grand Typography, Gold/Cream Contrast) -->
            <h1 id="hero-heading"
                class="font-serif-title text-4xl sm:text-6xl md:text-7xl lg:text-8xl font-bold tracking-tight text-[#fffdfa] leading-[1.08] drop-shadow-2xl"
                style="text-shadow: 0 4px 20px rgba(0, 0, 0, 0.85), 0 1px 3px rgba(0, 0, 0, 0.95);">
                {{ html_entity_decode($hero['headline'] ?? $bizName, ENT_QUOTES | ENT_HTML5, 'UTF-8') }}
            </h1>

            <!-- Concise Subtitle Generated Strictly from Verified Business Facts -->
            @if (!empty($hero['subheadline']))
                <p class="text-base sm:text-xl md:text-2xl text-[#f3ede1] font-light max-w-2xl mx-auto leading-relaxed drop-shadow-lg"
                   style="text-shadow: 0 2px 12px rgba(0, 0, 0, 0.85);">
                    {{ html_entity_decode($hero['subheadline'], ENT_QUOTES | ENT_HTML5, 'UTF-8') }}
                </p>
            @endif

            <!-- Call-to-Action Group -->
            <div class="flex flex-col sm:flex-row items-center justify-center gap-3.5 sm:gap-4 pt-2 sm:pt-4">
                <!-- Primary Action: View Our Menu (Smooth Anchor to Menu Section) -->
                <a href="#menu"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-8 py-4 rounded-full font-bold text-sm tracking-wide text-slate-950 transition-all duration-300 shadow-xl shadow-amber-950/40 hover:scale-105 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 focus-visible:ring-offset-2 focus-visible:ring-offset-black"
                   style="background: linear-gradient(135deg, #f59e0b 0%, #d4af37 50%, #b45309 100%);">
                    <span>View Our Menu</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </a>

                <!-- Secondary Action: Book a Table ONLY when valid booking/phone exists; Otherwise Contact Us -->
                @if ($hasBookingSystem)
                    @if (!empty($explicitBookingUrl))
                        <a href="{{ e($explicitBookingUrl) }}" target="_blank" rel="noopener noreferrer"
                           class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-8 py-4 rounded-full font-semibold text-sm tracking-wide bg-white/10 hover:bg-white/20 border border-amber-300/40 hover:border-amber-300/70 text-[#fffdfa] backdrop-blur-md transition-all duration-300 shadow-lg hover:scale-105 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 focus-visible:ring-offset-2 focus-visible:ring-offset-black">
                            <span>Book a Table</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    @else
                        <button type="button" onclick="openReservationModal()"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-8 py-4 rounded-full font-semibold text-sm tracking-wide bg-white/10 hover:bg-white/20 border border-amber-300/40 hover:border-amber-300/70 text-[#fffdfa] backdrop-blur-md transition-all duration-300 shadow-lg hover:scale-105 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 focus-visible:ring-offset-2 focus-visible:ring-offset-black">
                            <span>Book a Table</span>
                            <span aria-hidden="true">&rarr;</span>
                        </button>
                    @endif
                @else
                    <a href="#contact"
                       class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-8 py-4 rounded-full font-semibold text-sm tracking-wide bg-white/10 hover:bg-white/20 border border-amber-300/40 hover:border-amber-300/70 text-[#fffdfa] backdrop-blur-md transition-all duration-300 shadow-lg hover:scale-105 active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 focus-visible:ring-offset-2 focus-visible:ring-offset-black">
                        <span>Contact Us</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                @endif
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section id="about" class="py-20 md:py-28 {{ $isDark ? 'bg-slate-900' : 'bg-white' }}">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 space-y-10">
            <div class="text-center space-y-2">
                <span class="text-xs uppercase tracking-widest font-bold" style="color: var(--theme-primary)">Welcome</span>
                <h2 class="font-serif-title text-3xl md:text-4xl font-bold {{ $isDark ? 'text-white' : 'text-slate-900' }}">
                    {{ html_entity_decode($about['title'] ?? 'Our Story', ENT_QUOTES | ENT_HTML5, 'UTF-8') }}
                </h2>
                @if (!empty($about['tagline']))
                    <p class="text-sm font-medium italic font-serif-title" style="color: var(--theme-accent)">
                        {{ html_entity_decode($about['tagline'], ENT_QUOTES | ENT_HTML5, 'UTF-8') }}
                    </p>
                @endif
            </div>

            <div class="prose prose-lg max-w-none text-center leading-relaxed font-light {{ $isDark ? 'text-slate-300' : 'text-slate-600' }}">
                <p>{{ html_entity_decode($about['story'] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8') }}</p>
            </div>

            @if (!empty($about['highlights']) && is_array($about['highlights']))
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 pt-4 text-center">
                    @foreach ($about['highlights'] as $hl)
                        <div class="p-6 rounded-2xl border space-y-2 transition shadow-2xs hover:shadow-md theme-card">
                            <span class="text-2xl">✨</span>
                            <div class="text-sm font-semibold {{ $isDark ? 'text-slate-200' : 'text-slate-800' }}">{{ html_entity_decode($hl, ENT_QUOTES | ENT_HTML5, 'UTF-8') }}</div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <!-- Interactive Menu Section -->
    <section id="menu" class="py-20 md:py-28 border-y" style="background-color: var(--theme-bg); border-color: var(--theme-border)">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 space-y-10">
            <div class="text-center space-y-2">
                <span class="text-xs uppercase tracking-widest font-bold" style="color: var(--theme-primary)">Culinary Offerings</span>
                <h2 class="font-serif-title text-3xl md:text-5xl font-bold {{ $isDark ? 'text-white' : 'text-slate-900' }}">
                    {{ html_entity_decode($menu['title'] ?? 'Our Menu', ENT_QUOTES | ENT_HTML5, 'UTF-8') }}
                </h2>
                <p class="text-sm max-w-xl mx-auto" style="color: var(--theme-muted)">
                    {{ html_entity_decode($menu['description'] ?? 'Crafted fresh daily using high-quality ingredients and authentic culinary traditions.', ENT_QUOTES | ENT_HTML5, 'UTF-8') }}
                </p>
            </div>

            @if (!empty($menu['categories']) && is_array($menu['categories']))
                <!-- Interactive Category Navigation Pills & Instant Search Filter -->
                <div class="space-y-4">
                    <div class="flex flex-wrap items-center justify-center gap-2 pt-2" id="category-pills">
                        <button type="button" onclick="filterMenuCategory('all', this)"
                                class="cat-pill active px-4 py-2 rounded-full text-xs font-bold transition shadow-2xs border bg-slate-900 text-white border-slate-900">
                            All Items
                        </button>
                        @foreach ($menu['categories'] as $catIdx => $cat)
                            <button type="button" onclick="filterMenuCategory('cat-{{ $catIdx }}', this)"
                                    class="cat-pill px-4 py-2 rounded-full text-xs font-semibold transition shadow-2xs border {{ $isDark ? 'bg-slate-800 text-slate-300 border-slate-700 hover:bg-slate-700' : 'bg-white text-slate-700 border-slate-200 hover:border-slate-300' }}">
                                {{ html_entity_decode($cat['category_name'] ?? 'Section', ENT_QUOTES | ENT_HTML5, 'UTF-8') }}
                            </button>
                        @endforeach
                    </div>

                    <!-- Instant Dish Search Input -->
                    <div class="max-w-md mx-auto">
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 text-xs">
                                🔍
                            </span>
                            <input type="text" id="dish-search-input" onkeyup="searchMenuItems()"
                                   placeholder="Search menu (e.g. Pasta, Margherita, Tiramisù...)"
                                   class="w-full pl-9 pr-4 py-2.5 text-xs rounded-full border shadow-2xs focus:outline-none focus:ring-2 {{ $isDark ? 'bg-slate-900 border-slate-700 text-white focus:ring-amber-500' : 'bg-white border-slate-200 text-slate-900 focus:ring-amber-500' }}">
                        </div>
                    </div>
                </div>

                <!-- Categorized Menu Cards -->
                <div class="space-y-12 pt-4" id="menu-container">
                    @foreach ($menu['categories'] as $catIdx => $cat)
                        <div class="menu-category-group space-y-6" data-category="cat-{{ $catIdx }}">
                            <div class="border-b pb-2 flex items-center justify-between" style="border-color: var(--theme-border)">
                                <h3 class="font-serif-title text-2xl font-bold" style="color: var(--theme-primary-dark)">
                                    {{ html_entity_decode($cat['category_name'] ?? 'Specialties', ENT_QUOTES | ENT_HTML5, 'UTF-8') }}
                                </h3>
                                <span class="text-xs font-medium italic" style="color: var(--theme-muted)">Fresh to order</span>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                @foreach ($cat['items'] ?? [] as $item)
                                    @php
                                        $dishImg = $item['image'] ?? null;
                                        $cleanDishName = html_entity_decode($item['name'] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
                                        $cleanDishDesc = html_entity_decode($item['description'] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
                                        $cleanDishPrice = html_entity_decode($item['price'] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
                                    @endphp
                                    <div class="dish-card rounded-2xl border p-4 sm:p-5 flex gap-4 items-start theme-card {{ !empty($dishImg) ? 'cursor-pointer' : '' }}"
                                         data-dish-name="{{ strtolower($cleanDishName) }}"
                                         data-dish-desc="{{ strtolower($cleanDishDesc) }}"
                                         @if (!empty($dishImg)) onclick="openPhotoLightbox('{{ $dishImg }}', '{{ addslashes($cleanDishName) }} · {{ addslashes($cleanDishPrice) }}')" @endif>

                                        @if (!empty($dishImg))
                                            <!-- Dish Photo Thumbnail -->
                                            <div class="w-24 h-24 sm:w-28 sm:h-28 rounded-xl overflow-hidden shrink-0 bg-slate-100 relative group">
                                                <img src="{{ $dishImg }}" alt="{{ $cleanDishName }}"
                                                     class="w-full h-full object-cover group-hover:scale-108 transition duration-300">
                                                <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition flex items-center justify-center text-white text-xs">
                                                    🔍
                                                </div>
                                            </div>
                                        @endif

                                        <div class="flex-1 space-y-2">
                                            <div class="flex items-start justify-between gap-3">
                                                <h4 class="font-bold text-base {{ $isDark ? 'text-white' : 'text-slate-900' }}">
                                                    {{ $cleanDishName }}
                                                </h4>
                                                @if (!empty($cleanDishPrice))
                                                    <span class="font-bold text-xs sm:text-sm whitespace-nowrap px-2.5 py-1 rounded-lg border shadow-2xs"
                                                          style="background-color: var(--theme-badge-bg); color: var(--theme-badge-text); border-color: var(--theme-border)">
                                                        {{ $cleanDishPrice }}
                                                    </span>
                                                @endif
                                            </div>

                                            @if (!empty($cleanDishDesc))
                                                <p class="text-xs leading-relaxed" style="color: var(--theme-muted)">
                                                    {{ $cleanDishDesc }}
                                                </p>
                                            @endif

                                            @if (!empty($item['dietary']) && is_array($item['dietary']))
                                                <div class="flex flex-wrap gap-1.5 pt-1">
                                                    @foreach ($item['dietary'] as $tag)
                                                        <span class="inline-flex text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                            {{ html_entity_decode($tag, ENT_QUOTES | ENT_HTML5, 'UTF-8') }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <div id="no-search-results" class="hidden text-center py-12 text-slate-400 text-sm">
                    No dishes found matching your search. Try searching another ingredient or view all items.
                </div>
            @else
                <div class="text-center py-8 text-slate-400 text-sm">
                    Contact us directly for our complete seasonal menu.
                </div>
            @endif
        </div>
    </section>

    <!-- Hours & Location Section -->
    <section id="hours" class="py-20 md:py-28 {{ $isDark ? 'bg-slate-900' : 'bg-white' }}">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 space-y-12">
            <div class="text-center space-y-2">
                <span class="text-xs uppercase tracking-widest font-bold" style="color: var(--theme-primary)">Visit Us</span>
                <h2 class="font-serif-title text-3xl md:text-4xl font-bold {{ $isDark ? 'text-white' : 'text-slate-900' }}">
                    {{ html_entity_decode($hoursLoc['title'] ?? 'Hours & Location', ENT_QUOTES | ENT_HTML5, 'UTF-8') }}
                </h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-stretch">
                <!-- Location Details Card -->
                <div class="theme-card p-8 rounded-3xl border space-y-6 flex flex-col justify-between shadow-2xs">
                    <div class="space-y-5">
                        <div class="flex items-start space-x-4">
                            <span class="text-2xl">📍</span>
                            <div>
                                <h3 class="font-bold text-xs uppercase tracking-wider {{ $isDark ? 'text-slate-300' : 'text-slate-900' }}">Address</h3>
                                <p class="text-sm mt-1 leading-relaxed {{ $isDark ? 'text-slate-100' : 'text-slate-700' }}">{{ e($hoursLoc['address'] ?? $bizCity) }}</p>
                                @if (!empty($hoursLoc['directions_note']))
                                    <p class="text-xs mt-1" style="color: var(--theme-muted)">{{ e($hoursLoc['directions_note']) }}</p>
                                @endif
                            </div>
                        </div>

                        @if (!empty($hoursLoc['phone']))
                            <div class="flex items-start space-x-4">
                                <span class="text-2xl">📞</span>
                                <div>
                                    <h3 class="font-bold text-xs uppercase tracking-wider {{ $isDark ? 'text-slate-300' : 'text-slate-900' }}">Telephone</h3>
                                    <a href="tel:{{ e($cleanPhone) }}" class="text-sm font-semibold hover:underline" style="color: var(--theme-primary)">
                                        {{ e($hoursLoc['phone']) }}
                                    </a>
                                </div>
                            </div>
                        @endif

                        @if (!empty($hoursLoc['email']))
                            <div class="flex items-start space-x-4">
                                <span class="text-2xl">✉️</span>
                                <div>
                                    <h3 class="font-bold text-xs uppercase tracking-wider {{ $isDark ? 'text-slate-300' : 'text-slate-900' }}">Email</h3>
                                    <a href="mailto:{{ e($hoursLoc['email']) }}" class="text-sm hover:underline" style="color: var(--theme-primary)">
                                        {{ e($hoursLoc['email']) }}
                                    </a>
                                </div>
                            </div>
                        @endif
                    </div>

                    @if (!empty($hoursLoc['address']))
                        <a href="https://maps.google.com/?q={{ urlencode($bizName . ' ' . $hoursLoc['address']) }}" target="_blank"
                           class="inline-flex items-center justify-center px-6 py-3 rounded-xl bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 transition shadow-sm">
                            <span>Get Directions on Google Maps</span>
                            <span class="ml-1.5">&rarr;</span>
                        </a>
                    @endif
                </div>

                <!-- Hours Schedule Card -->
                <div class="theme-card p-8 rounded-3xl border space-y-6 shadow-2xs">
                    <div class="flex items-start space-x-4">
                        <span class="text-2xl">🕒</span>
                        <div class="w-full space-y-3">
                            <div class="flex items-center justify-between">
                                <h3 class="font-bold text-xs uppercase tracking-wider {{ $isDark ? 'text-slate-300' : 'text-slate-900' }}">Opening Hours</h3>
                                <!-- Live indicator -->
                                <span id="hours-live-pill" class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                                    <span>Verified</span>
                                </span>
                            </div>

                            <div id="raw-hours-text" class="p-4 rounded-2xl border text-sm font-medium whitespace-pre-line leading-relaxed {{ $isDark ? 'bg-slate-800/80 border-slate-700 text-slate-100' : 'bg-slate-50 border-slate-200 text-slate-800' }}">
                                {{ html_entity_decode($hoursLoc['hours'] ?? 'Please contact us for operating hours.', ENT_QUOTES | ENT_HTML5, 'UTF-8') }}
                            </div>

                            <p class="text-[11px] leading-tight" style="color: var(--theme-muted)">
                                Verified by restaurant owner. Hours may vary on national holidays.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Photo Gallery (if images present) -->
    @if (!empty($gallery['images']) && is_array($gallery['images']))
        <section id="gallery" class="py-20 md:py-28 border-t" style="background-color: var(--theme-bg); border-color: var(--theme-border)">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 space-y-10">
                <div class="text-center space-y-2">
                    <span class="text-xs uppercase tracking-widest font-bold" style="color: var(--theme-primary)">Atmosphere & Dishes</span>
                    <h2 class="font-serif-title text-3xl md:text-4xl font-bold {{ $isDark ? 'text-white' : 'text-slate-900' }}">
                        {{ html_entity_decode($gallery['title'] ?? 'Photo Gallery', ENT_QUOTES | ENT_HTML5, 'UTF-8') }}
                    </h2>
                    <p class="text-sm max-w-xl mx-auto" style="color: var(--theme-muted)">
                        {{ html_entity_decode($gallery['subtitle'] ?? 'A glimpse into our kitchen, handcrafted dishes, and welcoming dining experience.', ENT_QUOTES | ENT_HTML5, 'UTF-8') }}
                    </p>
                </div>

                <div class="grid grid-cols-2 {{ count($gallery['images']) === 2 ? 'sm:grid-cols-2 max-w-2xl mx-auto' : (count($gallery['images']) === 3 ? 'sm:grid-cols-3 max-w-4xl mx-auto' : 'sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4') }} gap-4 sm:gap-6">
                    @foreach ($gallery['images'] as $img)
                        @php
                            $imgCaption = html_entity_decode($img['caption'] ?? $bizName, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                        @endphp
                        <div class="group relative overflow-hidden rounded-2xl aspect-square bg-slate-100 border border-slate-200/80 shadow-2xs hover:shadow-lg cursor-pointer theme-card transition duration-300"
                             onclick="openPhotoLightbox('{{ $img['url'] }}', '{{ addslashes($imgCaption) }}')">
                            <img src="{{ $img['url'] }}" alt="{{ $imgCaption }}"
                                 loading="lazy"
                                 decoding="async"
                                 class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                            <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/25 to-transparent opacity-0 group-hover:opacity-100 transition duration-300 p-4 flex flex-col justify-end">
                                <span class="text-white text-xs font-semibold">{{ $imgCaption }}</span>
                                <span class="text-amber-300 text-[10px] mt-0.5 flex items-center space-x-1">
                                    <span>🔍</span>
                                    <span>Click to view full photo</span>
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- Contact & Reservation CTA Section -->
    <section id="contact" class="py-20 md:py-28 text-white relative overflow-hidden" style="background: linear-gradient(135deg, var(--theme-dark-sec) 0%, #030712 100%)">
        <div class="max-w-4xl mx-auto px-4 text-center space-y-8 relative z-10">
            <div class="space-y-3">
                <span class="text-xs uppercase tracking-widest font-bold" style="color: var(--theme-accent)">Reserve & Inquire</span>
                <h2 class="font-serif-title text-3xl md:text-5xl font-bold">
                    {{ html_entity_decode($contact['title'] ?? 'Book Your Table', ENT_QUOTES | ENT_HTML5, 'UTF-8') }}
                </h2>
                <p class="text-slate-200/90 text-sm md:text-base max-w-xl mx-auto font-light leading-relaxed">
                    {{ html_entity_decode($contact['message'] ?? 'We look forward to welcoming you. For reservations, private bookings, or inquiries, please contact us.', ENT_QUOTES | ENT_HTML5, 'UTF-8') }}
                </p>
            </div>

            <div class="flex flex-wrap justify-center gap-4">
                <button type="button" onclick="openReservationModal()"
                        class="px-8 py-4 rounded-full font-bold text-sm shadow-xl transition flex items-center space-x-2 hover:scale-105 active:scale-95"
                        style="background-color: var(--theme-primary); color: #ffffff">
                    <span>📅</span>
                    <span>Reserve Online Now</span>
                </button>

                @if (!empty($cleanPhone))
                    <a href="tel:{{ e($cleanPhone) }}"
                       class="px-8 py-4 rounded-full bg-white/10 hover:bg-white/20 border border-white/20 text-white font-semibold text-sm transition flex items-center space-x-2">
                        <span>📞</span>
                        <span>Call: {{ e($hoursLoc['phone']) }}</span>
                    </a>
                @endif
            </div>
        </div>
    </section>

    <!-- Public Footer -->
    <footer class="border-t py-8 text-xs {{ $isDark ? 'bg-slate-950 border-slate-800 text-slate-400' : 'bg-slate-900 border-slate-800 text-slate-400' }}">
        <div class="max-w-6xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div>
                &copy; {{ date('Y') }} {{ e($bizName) }}. All rights reserved.
            </div>
            <div class="flex items-center space-x-2 text-slate-500">
                <span>Verified Snapshot · Powered by</span>
                <a href="{{ route('home') }}" class="font-semibold text-amber-400 hover:underline">SupperSite AI</a>
                @if (!empty($publishedAt))
                    <span>· Published {{ \Carbon\Carbon::parse($publishedAt)->format('M j, Y') }}</span>
                @endif
            </div>
        </div>
    </footer>

    <!-- Sticky Bottom Mobile Action Bar (Mobile Only) -->
    <div class="sm:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border-t border-slate-200 dark:border-slate-800 p-2.5 flex items-center gap-2 shadow-lg">
        @if (!empty($cleanPhone))
            <a href="tel:{{ e($cleanPhone) }}"
               class="flex-1 py-3 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-900 dark:text-white text-xs font-bold text-center flex items-center justify-center space-x-1 border border-slate-200 dark:border-slate-700">
                <span>📞</span>
                <span>Call Us</span>
            </a>
        @endif
        <button type="button" onclick="openReservationModal()"
                class="flex-1 py-3 rounded-xl text-white text-xs font-bold text-center flex items-center justify-center space-x-1 shadow-sm"
                style="background-color: var(--theme-primary)">
            <span>📅</span>
            <span>Book Table</span>
        </button>
    </div>

    <!-- Floating Back-to-Top Button -->
    <button type="button" id="back-to-top" onclick="window.scrollTo({top: 0, behavior: 'smooth'})"
            class="hidden fixed bottom-18 sm:bottom-6 right-6 z-30 p-3 rounded-full bg-slate-900 text-white shadow-xl hover:bg-slate-800 transition opacity-90 hover:opacity-100"
            aria-label="Back to top">
        ↑
    </button>

    <!-- Interactive Table Reservation Modal -->
    <div id="reservation-modal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-black/70 backdrop-blur-sm transition-opacity" onclick="closeReservationModal()"></div>

        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-3xl bg-white dark:bg-slate-900 text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-lg border border-slate-200 dark:border-slate-800">
                <!-- Modal Header -->
                <div class="p-6 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between" style="background-color: var(--theme-bg)">
                    <div>
                        <span class="text-[10px] uppercase tracking-widest font-bold" style="color: var(--theme-primary)">Online Table Booking</span>
                        <h3 class="text-xl font-bold font-serif-title text-slate-900 dark:text-white" id="modal-title">
                            Reserve Table at {{ html_entity_decode($bizName, ENT_QUOTES | ENT_HTML5, 'UTF-8') }}
                        </h3>
                    </div>
                    <button type="button" onclick="closeReservationModal()" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-600 dark:text-slate-300 flex items-center justify-center font-bold text-sm">
                        &times;
                    </button>
                </div>

                <!-- Modal Body Form -->
                <form id="reservation-form" onsubmit="handleReservationSubmit(event)" class="p-6 space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Date</label>
                            <input type="date" id="res-date" required
                                   class="w-full text-xs p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Time</label>
                            <select id="res-time" required
                                    class="w-full text-xs p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-500">
                                <option value="12:00 PM">12:00 PM (Lunch)</option>
                                <option value="12:30 PM">12:30 PM (Lunch)</option>
                                <option value="1:00 PM">1:00 PM (Lunch)</option>
                                <option value="1:30 PM">1:30 PM (Lunch)</option>
                                <option value="6:00 PM" selected>6:00 PM (Dinner)</option>
                                <option value="6:30 PM">6:30 PM (Dinner)</option>
                                <option value="7:00 PM">7:00 PM (Dinner)</option>
                                <option value="7:30 PM">7:30 PM (Dinner)</option>
                                <option value="8:00 PM">8:00 PM (Dinner)</option>
                                <option value="8:30 PM">8:30 PM (Dinner)</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Guests</label>
                            <select id="res-guests" required
                                    class="w-full text-xs p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-500">
                                <option value="1 Guest">1 Guest</option>
                                <option value="2 Guests" selected>2 Guests</option>
                                <option value="3 Guests">3 Guests</option>
                                <option value="4 Guests">4 Guests</option>
                                <option value="5 Guests">5 Guests</option>
                                <option value="6+ Guests">6+ Guests (Party)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Seating Area</label>
                            <select id="res-seating"
                                    class="w-full text-xs p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-500">
                                <option value="Standard Table">Standard Table</option>
                                <option value="Outdoor Patio">Outdoor Patio</option>
                                <option value="Bar High-Top">Bar High-Top</option>
                                <option value="Quiet Corner">Quiet Corner / Romantic</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Full Name</label>
                        <input type="text" id="res-name" required placeholder="e.g. Maria Rossi"
                               class="w-full text-xs p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Phone Number / WhatsApp</label>
                        <input type="tel" id="res-phone" required placeholder="e.g. +1 312 555 0199"
                               class="w-full text-xs p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Special Notes (Optional)</label>
                        <input type="text" id="res-notes" placeholder="e.g. Birthday celebration, dietary allergies"
                               class="w-full text-xs p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-500">
                    </div>

                    <!-- Direct Confirmation Buttons -->
                    <div class="pt-2 space-y-2">
                        <button type="submit"
                                class="w-full py-3 rounded-xl text-white font-bold text-xs shadow-md transition flex items-center justify-center space-x-1.5"
                                style="background-color: var(--theme-primary)">
                            <span>✓</span>
                            <span>Confirm Reservation Request</span>
                        </button>

                        <div class="flex gap-2">
                            <button type="button" onclick="sendViaWhatsApp()"
                                    class="flex-1 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs transition flex items-center justify-center space-x-1 shadow-sm">
                                <span>💬</span>
                                <span>Book via WhatsApp</span>
                            </button>
                            @if (!empty($cleanPhone))
                                <a href="tel:{{ e($cleanPhone) }}"
                                   class="flex-1 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 dark:bg-slate-800 dark:text-white font-semibold text-xs transition flex items-center justify-center space-x-1 border border-slate-200 dark:border-slate-700">
                                    <span>📞</span>
                                    <span>Call to Book</span>
                                </a>
                            @endif
                        </div>
                    </div>
                </form>

                <!-- Confirmation Success & Official Digital Booking Receipt -->
                <div id="reservation-success" class="hidden p-5 sm:p-6 space-y-4">
                    <!-- Success Alert Header -->
                    <div class="flex items-center space-x-3 bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800/80 p-3 rounded-2xl">
                        <div class="w-9 h-9 rounded-full bg-emerald-500 text-white flex items-center justify-center text-base font-bold shrink-0 shadow-sm">
                            ✓
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-emerald-900 dark:text-emerald-200 font-serif-title">Table Slot Reserved Successfully!</h4>
                            <p class="text-[11px] text-emerald-700 dark:text-emerald-300 mt-0.5" id="res-success-message">
                                Your digital confirmation receipt has been generated below.
                            </p>
                        </div>
                    </div>

                    <!-- Printable & Savable Booking Receipt Card -->
                    <div id="booking-receipt-card" class="bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 space-y-3.5 shadow-xs relative overflow-hidden text-left">
                        <!-- Watermark -->
                        <div class="absolute -right-6 -bottom-6 w-28 h-28 rounded-full border-4 border-amber-500/10 flex items-center justify-center text-amber-500/15 font-black text-[11px] rotate-[-20deg] pointer-events-none select-none uppercase tracking-widest">
                            CONFIRMED
                        </div>

                        <!-- Receipt Header -->
                        <div class="flex justify-between items-start border-b border-slate-100 dark:border-slate-800/80 pb-3">
                            <div>
                                <span class="text-[10px] uppercase font-bold tracking-widest text-amber-600 dark:text-amber-400 block">Reservation Slip</span>
                                <h5 class="text-base font-bold text-slate-900 dark:text-white font-serif-title">{{ html_entity_decode($bizName, ENT_QUOTES | ENT_HTML5, 'UTF-8') }}</h5>
                                @if (!empty($hoursLoc['address']))
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 leading-tight">{{ e($hoursLoc['address']) }}</p>
                                @endif
                            </div>
                            <div class="text-right shrink-0">
                                <span class="text-[9px] text-slate-400 uppercase tracking-wider block font-semibold">Booking ID</span>
                                <span id="receipt-ref-no" class="font-mono text-xs font-black px-2 py-0.5 rounded-md bg-amber-50 text-amber-800 dark:bg-slate-800 dark:text-amber-300 border border-amber-200/80 dark:border-slate-700 inline-block">
                                    #BK-000000
                                </span>
                            </div>
                        </div>

                        <!-- Receipt Details Grid -->
                        <div class="grid grid-cols-2 gap-3 text-xs">
                            <div class="space-y-0.5">
                                <span class="text-[10px] uppercase tracking-wider font-semibold text-slate-400 block">Guest Name</span>
                                <span id="receipt-guest-name" class="font-bold text-slate-800 dark:text-slate-100 block truncate">—</span>
                            </div>
                            <div class="space-y-0.5">
                                <span class="text-[10px] uppercase tracking-wider font-semibold text-slate-400 block">Party Size</span>
                                <span id="receipt-party-size" class="font-bold text-slate-800 dark:text-slate-100 block">—</span>
                            </div>
                            <div class="space-y-0.5">
                                <span class="text-[10px] uppercase tracking-wider font-semibold text-slate-400 block">Date & Time Slot</span>
                                <span id="receipt-slot-time" class="font-bold text-amber-700 dark:text-amber-400 block">—</span>
                            </div>
                            <div class="space-y-0.5">
                                <span class="text-[10px] uppercase tracking-wider font-semibold text-slate-400 block">Seating Area</span>
                                <span id="receipt-seating-area" class="font-bold text-slate-800 dark:text-slate-100 block">—</span>
                            </div>
                            <div class="space-y-0.5">
                                <span class="text-[10px] uppercase tracking-wider font-semibold text-slate-400 block">Contact Phone</span>
                                <span id="receipt-guest-phone" class="font-semibold text-slate-700 dark:text-slate-300 block font-mono text-[11px]">—</span>
                            </div>
                            <div class="space-y-0.5">
                                <span class="text-[10px] uppercase tracking-wider font-semibold text-slate-400 block">Status</span>
                                <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                                    <span>●</span>
                                    <span>Table Slot Confirmed</span>
                                </span>
                            </div>
                        </div>

                        <!-- Special Notes Row if provided -->
                        <div id="receipt-notes-container" class="hidden text-xs bg-slate-50 dark:bg-slate-900/60 p-2.5 rounded-xl border border-slate-100 dark:border-slate-800">
                            <span class="text-[10px] uppercase font-semibold text-slate-400 block">Special Requests:</span>
                            <span id="receipt-guest-notes" class="text-slate-700 dark:text-slate-300 text-xs italic"></span>
                        </div>

                        <!-- Receipt Footer Stamp -->
                        <div class="pt-2 border-t border-dashed border-slate-200 dark:border-slate-800 flex items-center justify-between text-[10px] text-slate-400">
                            <span>Booked: <span id="receipt-issued-at">—</span></span>
                            <span class="font-mono text-amber-700 dark:text-amber-400 font-bold">★ OFFICIAL RECEIPT</span>
                        </div>
                    </div>

                    <!-- Action Buttons: Print / Save PDF / WhatsApp / Close -->
                    <div class="flex flex-col sm:flex-row gap-2 pt-1">
                        <button type="button" onclick="printBookingReceipt()"
                                class="flex-1 py-2.5 rounded-xl font-bold text-xs bg-slate-900 hover:bg-slate-800 text-white shadow-sm flex items-center justify-center space-x-1.5 transition">
                            <span>🖨️</span>
                            <span>Print / Save PDF</span>
                        </button>
                        <button type="button" onclick="sendReceiptToWhatsApp()"
                                class="flex-1 py-2.5 rounded-xl font-bold text-xs bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm flex items-center justify-center space-x-1.5 transition">
                            <span>📱</span>
                            <span>WhatsApp Receipt</span>
                        </button>
                        <button type="button" onclick="closeReservationModal()"
                                class="sm:w-auto px-4 py-2.5 rounded-xl font-semibold text-xs bg-slate-100 hover:bg-slate-200 text-slate-700 dark:bg-slate-800 dark:text-slate-200 transition">
                            Done
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Fullscreen Photo Lightbox Modal -->
    <div id="photo-lightbox" class="fixed inset-0 z-50 hidden bg-black/90 backdrop-blur-md flex flex-col items-center justify-center p-4" onclick="closePhotoLightbox()">
        <button type="button" onclick="closePhotoLightbox()" class="absolute top-6 right-6 text-white text-3xl font-light hover:text-amber-400 transition" aria-label="Close">
            &times;
        </button>
        <div class="max-w-4xl max-h-[85vh] flex flex-col items-center space-y-3" onclick="event.stopPropagation()">
            <img id="lightbox-img" src="" alt="Full Photo" class="max-w-full max-h-[75vh] object-contain rounded-2xl shadow-2xl border border-white/10">
            <p id="lightbox-caption" class="text-white text-sm font-medium text-center font-serif-title"></p>
        </div>
    </div>

    <!-- JavaScript Interactive Suite -->
    <script>
        // Set today as default reservation date
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date().toISOString().split('T')[0];
            const dateInput = document.getElementById('res-date');
            if (dateInput) {
                dateInput.min = today;
                dateInput.value = today;
            }

            // Calculate live open status
            updateLiveStatus();

            // Back to top scroll listener
            window.addEventListener('scroll', function() {
                const btt = document.getElementById('back-to-top');
                if (btt) {
                    if (window.scrollY > 300) {
                        btt.classList.remove('hidden');
                    } else {
                        btt.classList.add('hidden');
                    }
                }
            });
        });

        // Toggle mobile drawer menu
        function toggleMobileMenu() {
            const menu = document.getElementById('mobile-menu');
            const hamburger = document.getElementById('hamburger-icon');
            const close = document.getElementById('close-icon');
            if (menu.classList.contains('hidden')) {
                menu.classList.remove('hidden');
                hamburger.classList.add('hidden');
                close.classList.remove('hidden');
            } else {
                menu.classList.add('hidden');
                hamburger.classList.remove('hidden');
                close.classList.add('hidden');
            }
        }

        // Reservation Modal Controls
        function openReservationModal() {
            document.getElementById('reservation-modal').classList.remove('hidden');
            document.getElementById('reservation-form').classList.remove('hidden');
            document.getElementById('reservation-success').classList.add('hidden');
        }
        function closeReservationModal() {
            document.getElementById('reservation-modal').classList.add('hidden');
        }

        // Photo Lightbox Controls
        function openPhotoLightbox(url, caption) {
            document.getElementById('lightbox-img').src = url;
            document.getElementById('lightbox-caption').innerText = caption || '';
            document.getElementById('photo-lightbox').classList.remove('hidden');
        }
        function closePhotoLightbox() {
            document.getElementById('photo-lightbox').classList.add('hidden');
        }
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closePhotoLightbox();
                closeReservationModal();
            }
        });

        // Menu Category Filtering
        function filterMenuCategory(catKey, btn) {
            // Update button styles
            document.querySelectorAll('.cat-pill').forEach(function(el) {
                el.classList.remove('active', 'bg-slate-900', 'text-white', 'border-slate-900');
                el.classList.add('bg-white', 'text-slate-700', 'border-slate-200');
            });
            btn.classList.add('active', 'bg-slate-900', 'text-white', 'border-slate-900');
            btn.classList.remove('bg-white', 'text-slate-700', 'border-slate-200');

            // Filter groups
            const groups = document.querySelectorAll('.menu-category-group');
            groups.forEach(function(g) {
                if (catKey === 'all' || g.getAttribute('data-category') === catKey) {
                    g.classList.remove('hidden');
                } else {
                    g.classList.add('hidden');
                }
            });
        }

        // Instant Menu Search
        function searchMenuItems() {
            const query = document.getElementById('dish-search-input').value.toLowerCase().trim();
            const cards = document.querySelectorAll('.dish-card');
            let visibleCount = 0;

            cards.forEach(function(card) {
                const name = card.getAttribute('data-dish-name') || '';
                const desc = card.getAttribute('data-dish-desc') || '';
                if (name.includes(query) || desc.includes(query)) {
                    card.classList.remove('hidden');
                    visibleCount++;
                } else {
                    card.classList.add('hidden');
                }
            });

            const noResults = document.getElementById('no-search-results');
            if (visibleCount === 0 && query.length > 0) {
                noResults.classList.remove('hidden');
            } else {
                noResults.classList.add('hidden');
            }
        }

        let currentBookingReceipt = null;

        // Handle reservation form submission & generate official digital receipt
        function handleReservationSubmit(e) {
            e.preventDefault();
            const name = (document.getElementById('res-name').value || '').trim();
            const date = document.getElementById('res-date').value || '';
            const time = document.getElementById('res-time').value || '';
            const guests = document.getElementById('res-guests').value || '2 Guests';
            const seating = document.getElementById('res-seating').value || 'Standard Table';
            const phone = (document.getElementById('res-phone').value || '').trim();
            const notes = (document.getElementById('res-notes').value || '').trim();

            // Generate unique Booking Reference: #BK-XXXXXX
            const randomCode = Math.floor(100000 + Math.random() * 900000);
            const refNo = `BK-${randomCode}`;
            const now = new Date();
            const issuedAt = now.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' }) + ' ' + now.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' });

            currentBookingReceipt = {
                refNo: refNo,
                name: name,
                date: date,
                time: time,
                guests: guests,
                seating: seating,
                phone: phone,
                notes: notes,
                issuedAt: issuedAt
            };

            // Populate Receipt Card Elements
            document.getElementById('receipt-ref-no').innerText = `#${refNo}`;
            document.getElementById('receipt-guest-name').innerText = name || 'Valued Guest';
            document.getElementById('receipt-party-size').innerText = guests;
            document.getElementById('receipt-slot-time').innerText = `${date} · ${time}`;
            document.getElementById('receipt-seating-area').innerText = seating;
            document.getElementById('receipt-guest-phone').innerText = phone || 'N/A';
            document.getElementById('receipt-issued-at').innerText = issuedAt;

            const notesContainer = document.getElementById('receipt-notes-container');
            const notesEl = document.getElementById('receipt-guest-notes');
            if (notes) {
                notesEl.innerText = `"${notes}"`;
                notesContainer.classList.remove('hidden');
            } else {
                notesContainer.classList.add('hidden');
            }

            const msgEl = document.getElementById('res-success-message');
            if (msgEl) {
                msgEl.innerText = `Thank you, ${name}! Your slot for ${guests} on ${date} at ${time} has been reserved.`;
            }

            // Hide form and display receipt slip
            document.getElementById('reservation-form').classList.add('hidden');
            document.getElementById('reservation-success').classList.remove('hidden');
        }

        // Print or Save PDF Receipt
        function printBookingReceipt() {
            window.print();
        }

        // Send confirmation receipt to WhatsApp
        function sendReceiptToWhatsApp() {
            const bizPhone = '{{ $cleanPhone }}';
            const b = currentBookingReceipt || {
                refNo: 'BK-CONFIRMED',
                name: document.getElementById('res-name').value || 'Guest',
                date: document.getElementById('res-date').value || 'Today',
                time: document.getElementById('res-time').value || 'Slot',
                guests: document.getElementById('res-guests').value || '2 Guests',
                seating: document.getElementById('res-seating').value || 'Standard',
                phone: document.getElementById('res-phone').value || '',
                notes: document.getElementById('res-notes').value || '',
                issuedAt: 'Just Now'
            };

            const text = encodeURIComponent(
                `*OFFICIAL TABLE RESERVATION RECEIPT*\n` +
                `====================================\n` +
                `Restaurant: {{ html_entity_decode($bizName, ENT_QUOTES | ENT_HTML5, 'UTF-8') }}\n` +
                `Booking ID: #${b.refNo}\n` +
                `Guest: ${b.name}\n` +
                `Date & Slot: ${b.date} at ${b.time}\n` +
                `Party Size: ${b.guests}\n` +
                `Seating: ${b.seating}\n` +
                `Phone: ${b.phone}\n` +
                (b.notes ? `Special Notes: ${b.notes}\n` : '') +
                `Status: Confirmed Slot\n` +
                `Issued: ${b.issuedAt}\n` +
                `====================================\n` +
                `Looking forward to dining with you!`
            );
            const targetPhone = b.phone ? b.phone.replace(/[^0-9]/g, '') : bizPhone;
            const waUrl = bizPhone ? `https://wa.me/${bizPhone}?text=${text}` : `https://api.whatsapp.com/send?text=${text}`;
            window.open(waUrl, '_blank');
        }

        // WhatsApp direct booking helper
        function sendViaWhatsApp() {
            const bizPhone = '{{ $cleanPhone }}';
            const name = document.getElementById('res-name').value || 'Guest';
            const date = document.getElementById('res-date').value || 'Today';
            const time = document.getElementById('res-time').value || 'Evening';
            const guests = document.getElementById('res-guests').value || '2 Guests';
            const seating = document.getElementById('res-seating').value || 'Standard';

            const text = encodeURIComponent(
                `Hello {{ e($bizName) }}! I would like to book a table for ${guests} on ${date} at ${time} (${seating}). Name: ${name}`
            );
            const waUrl = bizPhone ? `https://wa.me/${bizPhone}?text=${text}` : `https://api.whatsapp.com/send?text=${text}`;
            window.open(waUrl, '_blank');
        }

        // Real-time "Open Now" detector based on current hour and day
        function updateLiveStatus() {
            const now = new Date();
            const hour = now.getHours();
            // Standard restaurant service window: 11:30 AM - 10:30 PM
            const isOpen = (hour >= 11 && hour < 23);

            const pill = document.getElementById('live-status-pill');
            const statusText = document.getElementById('live-status-text');
            const hoursPill = document.getElementById('hours-live-pill');

            if (isOpen) {
                if (statusText) statusText.innerText = 'Open Now';
                if (pill) {
                    pill.classList.remove('bg-rose-100', 'text-rose-800', 'border-rose-300');
                    pill.classList.add('bg-emerald-100', 'text-emerald-800', 'border-emerald-300');
                }
                if (hoursPill) {
                    hoursPill.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span> <span>Open Now</span>';
                    hoursPill.className = 'inline-flex items-center space-x-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300';
                }
            } else {
                if (statusText) statusText.innerText = 'Opens at 11:30 AM';
                if (pill) {
                    pill.classList.remove('bg-emerald-100', 'text-emerald-800', 'border-emerald-300');
                    pill.classList.add('bg-slate-100', 'text-slate-700', 'border-slate-300');
                }
                if (hoursPill) {
                    hoursPill.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> <span>Closed Now · Opens 11:30 AM</span>';
                    hoursPill.className = 'inline-flex items-center space-x-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300';
                }
            }
        }
    </script>

</body>
</html>