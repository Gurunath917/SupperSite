<?php

namespace App\Console\Commands;

use App\Models\Business;
use App\Models\PublishedSite;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ExportPublicSitesCommand extends Command
{
    protected $signature = 'sites:export-static {--dest=docs : Destination directory for exported sites}';
    protected $description = 'Export all published website snapshots to static HTML for free GitHub Pages hosting';

    public function handle(): int
    {
        $destOption = $this->option('dest');
        $dest = base_path($destOption);

        $this->info("Exporting published sites to: {$dest}");

        File::ensureDirectoryExists($dest);
        File::ensureDirectoryExists("{$dest}/sites");

        // Touch .nojekyll so GitHub Pages serves all assets directly without Jekyll processing
        File::put("{$dest}/.nojekyll", '');

        $publishedSites = PublishedSite::with('business')->get();

        if ($publishedSites->isEmpty()) {
            $this->warn('No published sites found to export.');
            File::put("{$dest}/index.html", $this->generateDirectoryHtml([]));
            File::put("{$dest}/404.html", $this->generate404Html());
            return Command::SUCCESS;
        }

        $exportedList = [];

        foreach ($publishedSites as $published) {
            $business = $published->business;
            $slug = $published->slug;
            $snapshot = $published->snapshot_data;

            $businessData = $snapshot['business'] ?? [
                'name' => $business?->name ?? 'Business',
                'city' => $business?->city ?? '',
                'category' => $business?->category ?? '',
                'slug' => $slug,
            ];
            $sections = $snapshot['sections'] ?? [];
            $theme = $snapshot['theme_config'] ?? [];
            $verifiedFacts = $snapshot['verified_facts'] ?? [];
            $publishedAt = $published->published_at;
            $isPreview = false;

            $html = view('public.site', compact(
                'published',
                'businessData',
                'sections',
                'theme',
                'verifiedFacts',
                'publishedAt',
                'isPreview'
            ))->render();

            // Write to docs/sites/{slug}/index.html
            File::ensureDirectoryExists("{$dest}/sites/{$slug}");
            File::put("{$dest}/sites/{$slug}/index.html", $html);

            // Also write to docs/{slug}/index.html for clean shorthand URLs
            File::ensureDirectoryExists("{$dest}/{$slug}");
            File::put("{$dest}/{$slug}/index.html", $html);

            // Also write simplified name alias (e.g. hotel-maratha-darbar, dakshin-bhavan)
            $cleanNameSlug = \Illuminate\Support\Str::slug($businessData['name']);
            if (!empty($cleanNameSlug) && $cleanNameSlug !== $slug) {
                File::ensureDirectoryExists("{$dest}/sites/{$cleanNameSlug}");
                File::put("{$dest}/sites/{$cleanNameSlug}/index.html", $html);
                File::ensureDirectoryExists("{$dest}/{$cleanNameSlug}");
                File::put("{$dest}/{$cleanNameSlug}/index.html", $html);
                $this->info("  ↳ Created clean alias: /sites/{$cleanNameSlug}/");
            }

            $this->info("✓ Exported: {$businessData['name']} -> /sites/{$slug}/");

            $exportedList[] = [
                'name' => $businessData['name'],
                'city' => $businessData['city'] ?? '',
                'category' => $businessData['category'] ?? 'Restaurant & Cafe',
                'slug' => $slug,
                'tagline' => $sections['hero']['subheadline'] ?? 'Authentic flavors, verified ingredients, unforgettable dining.',
                'headline' => $sections['hero']['headline'] ?? $businessData['name'],
                'theme' => $theme['name'] ?? 'Warm Tuscan',
                'primary' => $theme['primary_color'] ?? '#d97706',
                'phone' => $sections['hours_location']['phone'] ?? '',
                'address' => $sections['hours_location']['address'] ?? ($businessData['city'] ?? ''),
                'version' => $published->version,
                'published_at' => $published->published_at?->format('M d, Y') ?? 'Recently',
            ];
        }

        // Generate the Directory / Landing Page at docs/index.html
        $indexHtml = $this->generateDirectoryHtml($exportedList);
        File::put("{$dest}/index.html", $indexHtml);

        // Generate 404 fallback page at docs/404.html
        $notFoundHtml = $this->generate404Html();
        File::put("{$dest}/404.html", $notFoundHtml);

        $this->info("✓ Generated Showcase Portal at {$dest}/index.html");
        $this->info("✓ Generated 404 Handler at {$dest}/404.html");
        $this->info("Export completed successfully! (" . count($exportedList) . " sites exported)");

        return Command::SUCCESS;
    }

    protected function generateDirectoryHtml(array $sites): string
    {
        $siteCards = '';
        foreach ($sites as $s) {
            $name = htmlspecialchars($s['name']);
            $city = htmlspecialchars($s['city']);
            $category = htmlspecialchars($s['category']);
            $tagline = htmlspecialchars($s['tagline']);
            $slug = htmlspecialchars($s['slug']);
            $themeName = htmlspecialchars($s['theme']);
            $color = htmlspecialchars($s['primary']);
            $phone = htmlspecialchars($s['phone']);
            $address = htmlspecialchars($s['address']);
            $publishedAt = htmlspecialchars($s['published_at']);

            $siteCards .= <<<HTML
            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm hover:shadow-xl transition-all duration-300 overflow-hidden flex flex-col justify-between group">
                <div class="p-7 space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center text-[11px] font-bold px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 mr-1.5 animate-pulse"></span>
                            Live & Verified
                        </span>
                        <span class="text-[11px] font-semibold text-slate-400">{$city}</span>
                    </div>

                    <div class="space-y-1.5">
                        <h3 class="text-2xl font-bold text-slate-900 group-hover:text-amber-600 transition-colors font-serif">
                            {$name}
                        </h3>
                        <p class="text-xs font-semibold text-amber-700">{$category}</p>
                        <p class="text-xs text-slate-500 leading-relaxed pt-1 line-clamp-2">
                            {$tagline}
                        </p>
                    </div>

                    <div class="pt-2 border-t border-slate-100 text-[11px] text-slate-500 space-y-1">
                        {$this->formatDetailRow('📍', $address)}
                        {$this->formatDetailRow('📞', $phone)}
                        <div class="flex items-center space-x-1.5 pt-1 text-[10px] text-slate-400">
                            <span>🎨 Theme: {$themeName}</span>
                            <span>·</span>
                            <span>Updated {$publishedAt}</span>
                        </div>
                    </div>
                </div>

                <div class="p-5 bg-slate-50 border-t border-slate-100 flex items-center justify-between gap-3">
                    <a href="./sites/{$slug}/" class="flex-1 text-center py-2.5 px-4 rounded-xl text-xs font-bold text-white transition shadow-sm hover:opacity-95" style="background-color: {$color};">
                        Visit Official Website &rarr;
                    </a>
                    <a href="./sites/{$slug}/" target="_blank" class="p-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-600 text-xs" title="Open in new tab">
                        ↗
                    </a>
                </div>
            </div>
HTML;
        }

        $count = count($sites);

        return <<<HTML
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SupperSite AI — Live Published Websites Directory</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
        .font-serif { font-family: 'Playfair Display', Georgia, serif; }
    </style>
</head>
<body class="bg-gradient-to-b from-amber-50/40 via-white to-slate-50 min-h-screen text-slate-800 antialiased flex flex-col justify-between">

    <!-- Top Header -->
    <header class="border-b border-slate-200/80 bg-white/80 backdrop-blur-md sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-6 py-4 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-2xl bg-amber-500 text-white flex items-center justify-center font-bold text-lg shadow-md shadow-amber-500/20">
                    🍽️
                </div>
                <div>
                    <h1 class="text-lg font-extrabold text-slate-900 leading-none">SupperSite AI</h1>
                    <p class="text-[11px] text-slate-500 mt-0.5">Published Websites Showcase</p>
                </div>
            </div>
            <div class="flex items-center space-x-3 text-xs">
                <span class="inline-flex items-center px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 font-semibold border border-emerald-200">
                    {$count} Published Websites
                </span>
                <a href="https://github.com/Gurunath917/SupperSite" target="_blank" class="px-3.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold transition">
                    GitHub Repo ↗
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-6 py-12 flex-1 w-full space-y-12">
        <div class="text-center max-w-2xl mx-auto space-y-4">
            <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-amber-100 text-amber-900 text-xs font-semibold">
                <span>✨ 100% Free Public Hosting</span>
                <span>·</span>
                <span>GitHub Pages Global CDN</span>
            </div>
            <h2 class="text-4xl md:text-5xl font-black text-slate-900 tracking-tight font-serif">
                Discover Verified Hospitality Websites
            </h2>
            <p class="text-sm md:text-base text-slate-600 leading-relaxed">
                Hand-crafted, fact-verified websites generated from actual restaurant menus, operating hours, and photo sources.
            </p>
        </div>

        <!-- Cards Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            {$siteCards}
        </div>
    </main>

    <!-- Footer -->
    <footer class="border-t border-slate-200 bg-white py-8 text-center text-xs text-slate-500">
        <div class="max-w-7xl mx-auto px-6 space-y-2">
            <p class="font-semibold text-slate-700">Powered by SupperSite AI</p>
            <p>From menu & candidate web sources to production-ready websites. Hosted free on GitHub Pages.</p>
        </div>
    </footer>

</body>
</html>
HTML;
    }

    protected function formatDetailRow(string $icon, string $text): string
    {
        if (empty($text)) {
            return '';
        }
        $escaped = htmlspecialchars($text);
        return "<div class=\"flex items-center space-x-1.5 truncate\"><span>{$icon}</span><span class=\"truncate\">{$escaped}</span></div>";
    }

    protected function generate404Html(): string
    {
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Page Not Found — SupperSite AI</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-6 text-slate-800">
    <div class="max-w-md w-full bg-white rounded-3xl p-8 border border-slate-200 text-center space-y-4 shadow-sm">
        <div class="w-16 h-16 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-3xl mx-auto">
            🍽️
        </div>
        <h1 class="text-2xl font-bold text-slate-900 font-serif">Website or Page Not Found</h1>
        <p class="text-xs text-slate-500 leading-relaxed">
            The requested website route does not exist or has been unpublished by its owner.
        </p>
        <div class="pt-2">
            <a href="./" class="inline-flex px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs transition">
                &larr; Back to Published Directory
            </a>
        </div>
    </div>
</body>
</html>
HTML;
    }
}
