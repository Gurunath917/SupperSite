<?php

namespace App\Console\Commands;

use App\Models\Business;
use App\Models\PublishedSite;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ExportPublicSitesCommand extends Command
{
    protected $signature = 'sites:export-static {--dest=docs : Destination directory for exported sites}';
    protected $description = 'Export all published website snapshots and assets to static HTML for free GitHub Pages hosting';

    public function handle(): int
    {
        @set_time_limit(180);
        $destOption = $this->option('dest');
        $dest = base_path($destOption);

        $this->info("Exporting published sites to: {$dest}");

        File::ensureDirectoryExists($dest);
        File::ensureDirectoryExists("{$dest}/sites");

        // 2. Touch .nojekyll so GitHub Pages serves raw files without Jekyll processing
        File::put("{$dest}/.nojekyll", '');

        // 3. Copy uploaded business images from storage/app/public/businesses to docs/storage/businesses
        $storageSource = storage_path('app/public/businesses');
        $storageDest = "{$dest}/storage/businesses";
        if (File::exists($storageSource)) {
            File::ensureDirectoryExists($storageDest);
            $this->copyOptimizedImages($storageSource, $storageDest);
            $this->info("✓ Copied and web-optimized images to {$storageDest}");
        }

        // 4. Fetch genuine published sites and all businesses (exclude automated test slugs)
        $businesses = Business::where('slug', 'not like', 'test-%')
            ->where('slug', 'not like', '%test%')
            ->where('slug', 'not like', 'sunset-grill%')
            ->where('slug', 'not like', 'original-pasta-house%')
            ->where('slug', 'not like', 'pizzaria-bella%')
            ->where('slug', 'not like', 'coastal-seafood%')
            ->get();

        $publishedSites = PublishedSite::with('business')
            ->whereHas('business', function ($query) {
                $query->where('status', 'published');
            })
            ->where('slug', 'not like', 'test-%')
            ->where('slug', 'not like', '%test%')
            ->where('slug', 'not like', 'sunset-grill%')
            ->where('slug', 'not like', 'original-pasta-house%')
            ->where('slug', 'not like', 'pizzaria-bella%')
            ->where('slug', 'not like', 'coastal-seafood%')
            ->get();

        $activeSlugs = [];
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

            $rawHtml = view('public.site', compact(
                'published',
                'businessData',
                'sections',
                'theme',
                'verifiedFacts',
                'publishedAt',
                'isPreview'
            ))->render();

            // Depth 2 for docs/sites/{slug}/index.html -> needs ../../storage/
            $htmlDepth2 = $this->rewriteImageUrls($rawHtml, '../../storage/');
            File::ensureDirectoryExists("{$dest}/sites/{$slug}");
            File::put("{$dest}/sites/{$slug}/index.html", $htmlDepth2);

            // Depth 1 for docs/{slug}/index.html -> needs ../storage/
            $htmlDepth1 = $this->rewriteImageUrls($rawHtml, '../storage/');
            File::ensureDirectoryExists("{$dest}/{$slug}");
            File::put("{$dest}/{$slug}/index.html", $htmlDepth1);

            $activeSlugs[$slug] = true;

            // Clean shorthand name alias (e.g. hotel-maratha-darbar, dakshin-bhavan)
            $cleanNameSlug = \Illuminate\Support\Str::slug($businessData['name']);
            if (!empty($cleanNameSlug) && $cleanNameSlug !== $slug) {
                File::ensureDirectoryExists("{$dest}/sites/{$cleanNameSlug}");
                File::put("{$dest}/sites/{$cleanNameSlug}/index.html", $htmlDepth2);
                File::ensureDirectoryExists("{$dest}/{$cleanNameSlug}");
                File::put("{$dest}/{$cleanNameSlug}/index.html", $htmlDepth1);
                $activeSlugs[$cleanNameSlug] = true;
                $this->info("  ↳ Created clean alias: /sites/{$cleanNameSlug}/");
            }

            $this->info("✓ Exported: {$businessData['name']} -> /sites/{$slug}/");

            // Hero image or first dish image for portal card
            $heroImage = $sections['hero']['background_image'] ?? ($sections['hero']['hero_image'] ?? '');
            if (!empty($heroImage)) {
                $heroImage = $this->rewriteImageUrls($heroImage, './storage/');
            }

            $exportedList[] = [
                'name' => $businessData['name'],
                'city' => $businessData['city'] ?? '',
                'category' => $businessData['category'] ?? 'Restaurant & Cafe',
                'slug' => $slug,
                'clean_slug' => $cleanNameSlug,
                'tagline' => $sections['hero']['subheadline'] ?? 'Authentic flavors, verified ingredients, unforgettable dining.',
                'theme' => $theme['name'] ?? 'Warm Tuscan',
                'primary' => $theme['primary_color'] ?? '#d97706',
                'phone' => $sections['hours_location']['phone'] ?? '',
                'address' => $sections['hours_location']['address'] ?? ($businessData['city'] ?? ''),
                'image' => $heroImage,
                'published_at' => $published->published_at?->format('M d, Y') ?? 'Recently',
            ];
        }

        // Export Unpublished notices for draft/unpublished businesses
        foreach ($businesses as $biz) {
            if ($biz->status !== 'published') {
                $slug = $biz->slug;
                $cleanNameSlug = \Illuminate\Support\Str::slug($biz->name);

                $unpubHtmlDepth2 = $this->generateUnpublishedHtml($biz->name, $biz->city ?? '', '../../index.html');
                $unpubHtmlDepth1 = $this->generateUnpublishedHtml($biz->name, $biz->city ?? '', '../index.html');

                File::ensureDirectoryExists("{$dest}/sites/{$slug}");
                File::put("{$dest}/sites/{$slug}/index.html", $unpubHtmlDepth2);

                File::ensureDirectoryExists("{$dest}/{$slug}");
                File::put("{$dest}/{$slug}/index.html", $unpubHtmlDepth1);

                $activeSlugs[$slug] = true;

                if (!empty($cleanNameSlug) && $cleanNameSlug !== $slug) {
                    File::ensureDirectoryExists("{$dest}/sites/{$cleanNameSlug}");
                    File::put("{$dest}/sites/{$cleanNameSlug}/index.html", $unpubHtmlDepth2);
                    File::ensureDirectoryExists("{$dest}/{$cleanNameSlug}");
                    File::put("{$dest}/{$cleanNameSlug}/index.html", $unpubHtmlDepth1);
                    $activeSlugs[$cleanNameSlug] = true;
                }

                $this->info("✓ Set unpublished notice: {$biz->name} -> /sites/{$slug}/");
            }
        }

        // Clean obsolete/orphaned site directories
        $this->cleanObsoleteDirectories($dest, $activeSlugs);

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

    /**
     * Rewrite localhost/absolute storage URLs to relative storage paths.
     */
    protected function rewriteImageUrls(string $html, string $replacementPrefix): string
    {
        return preg_replace(
            '#(?:https?://(?:127\.0\.0\.1|localhost)(?::\d+)?/storage/|/(?:storage/)|(?<![.\w])storage/)#',
            $replacementPrefix,
            $html
        );
    }

    /**
     * Copy business images and optimize web resolution/file size using GD.
     */
    protected function copyOptimizedImages(string $sourceDir, string $targetDir): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($sourceDir, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            $subPath = $iterator->getSubPathName();
            $targetPath = $targetDir . DIRECTORY_SEPARATOR . $subPath;

            if ($item->isDir()) {
                File::ensureDirectoryExists($targetPath);
            } else {
                $ext = strtolower($item->getExtension());
                if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp'])) {
                    if (File::exists($targetPath) && File::size($targetPath) > 0) {
                        continue;
                    }

                    File::ensureDirectoryExists(dirname($targetPath));

                    // Resize very large camera images (>600KB) to 1600px max width/height
                    if ($item->getSize() > 600 * 1024 && extension_loaded('gd')) {
                        $this->optimizeImage($item->getPathname(), $targetPath, $ext);
                    } else {
                        File::copy($item->getPathname(), $targetPath);
                    }
                }
            }
        }
    }

    protected function optimizeImage(string $src, string $dst, string $ext): void
    {
        try {
            $img = null;
            if ($ext === 'png') {
                $img = @imagecreatefrompng($src);
            } elseif (in_array($ext, ['jpg', 'jpeg'])) {
                $img = @imagecreatefromjpeg($src);
            } elseif ($ext === 'webp') {
                $img = @imagecreatefromwebp($src);
            }

            if (!$img) {
                File::copy($src, $dst);
                return;
            }

            $w = imagesx($img);
            $h = imagesy($img);
            $maxDim = 1600;

            if ($w > $maxDim || $h > $maxDim) {
                $scale = min($maxDim / $w, $maxDim / $h);
                $newW = (int)($w * $scale);
                $newH = (int)($h * $scale);
                $resized = imagecreatetruecolor($newW, $newH);

                if ($ext === 'png') {
                    imagealphablending($resized, false);
                    imagesavealpha($resized, true);
                }

                imagecopyresampled($resized, $img, 0, 0, 0, 0, $newW, $newH, $w, $h);
                imagedestroy($img);
                $img = $resized;
            }

            if ($ext === 'png') {
                imagepng($img, $dst, 1);
            } elseif (in_array($ext, ['jpg', 'jpeg'])) {
                imagejpeg($img, $dst, 82);
            } elseif ($ext === 'webp') {
                imagewebp($img, $dst, 82);
            } else {
                File::copy($src, $dst);
            }

            imagedestroy($img);
        } catch (\Throwable $e) {
            File::copy($src, $dst);
        }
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
            $cleanSlug = htmlspecialchars($s['clean_slug'] ?: $s['slug']);
            $themeName = htmlspecialchars($s['theme']);
            $color = htmlspecialchars($s['primary']);
            $phone = htmlspecialchars($s['phone']);
            $address = htmlspecialchars($s['address']);
            $publishedAt = htmlspecialchars($s['published_at']);
            $img = $s['image'] ?? '';

            $imgHtml = !empty($img) ? <<<HTML
                <div class="h-44 w-full overflow-hidden bg-slate-900 relative">
                    <img src="{$img}" alt="{$name}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-transparent to-transparent"></div>
                    <span class="absolute top-3 right-3 text-[10px] font-bold px-2.5 py-1 rounded-full bg-white/90 text-slate-800 backdrop-blur-sm shadow-sm">
                        {$city}
                    </span>
                </div>
HTML : '';

            $siteCards .= <<<HTML
            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm hover:shadow-xl transition-all duration-300 overflow-hidden flex flex-col justify-between group">
                <div>
                    {$imgHtml}
                    <div class="p-6 space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="inline-flex items-center text-[11px] font-bold px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200">
                                <span class="w-2 h-2 rounded-full bg-emerald-500 mr-1.5 animate-pulse"></span>
                                Verified & Official
                            </span>
                            <span class="text-[11px] font-semibold text-amber-700 bg-amber-50 px-2.5 py-0.5 rounded-full border border-amber-100">{$category}</span>
                        </div>

                        <div class="space-y-1">
                            <h3 class="text-2xl font-bold text-slate-900 group-hover:text-amber-600 transition-colors font-serif">
                                {$name}
                            </h3>
                            <p class="text-xs text-slate-500 leading-relaxed line-clamp-2">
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
                </div>

                <div class="p-5 bg-slate-50 border-t border-slate-100 flex items-center justify-between gap-3">
                    <a href="./sites/{$cleanSlug}/" class="flex-1 text-center py-2.5 px-4 rounded-xl text-xs font-bold text-white transition shadow-sm hover:opacity-95" style="background-color: {$color};">
                        Visit Official Website &rarr;
                    </a>
                    <a href="./sites/{$cleanSlug}/" target="_blank" class="p-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-600 text-xs" title="Open in new tab">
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
    <title>SupperSite — Live Official Hospitality Websites</title>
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
                    <h1 class="text-lg font-extrabold text-slate-900 leading-none">SupperSite</h1>
                    <p class="text-[11px] text-slate-500 mt-0.5">Live Hospitality Websites Showcase</p>
                </div>
            </div>
            <div class="flex items-center space-x-3 text-xs">
                <span class="inline-flex items-center px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 font-semibold border border-emerald-200">
                    {$count} Official Websites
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
                <span>✨ Verified Hospitality Directory</span>
                <span>·</span>
                <span>Hosted on GitHub Pages</span>
            </div>
            <h2 class="text-4xl md:text-5xl font-black text-slate-900 tracking-tight font-serif">
                Official Restaurant & Cafe Websites
            </h2>
            <p class="text-sm md:text-base text-slate-600 leading-relaxed">
                Hand-crafted websites featuring authentic menus, verified prices, operating hours, and photo galleries.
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
            <p class="font-semibold text-slate-700">Official Hospitality Websites</p>
            <p>Crafted from authentic menus and verified business facts. Hosted on GitHub Pages.</p>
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
    <title>Website Not Found</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-6 text-slate-800">
    <div class="max-w-md w-full bg-white rounded-3xl p-8 border border-slate-200 text-center space-y-4 shadow-sm">
        <div class="w-16 h-16 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-3xl mx-auto">
            🍽️
        </div>
        <h1 class="text-2xl font-bold text-slate-900 font-serif">Website Not Found</h1>
        <p class="text-xs text-slate-500 leading-relaxed">
            The requested website route does not exist or has been unpublished by its owner.
        </p>
        <div class="pt-2">
            <a href="./" class="inline-flex px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs transition">
                &larr; Back to Directory
            </a>
        </div>
    </div>
</body>
</html>
HTML;
    }

    protected function generateUnpublishedHtml(string $businessName, string $city = '', string $backUrl = '../../index.html'): string
    {
        $escapedName = htmlspecialchars($businessName);
        $escapedCity = htmlspecialchars($city);
        $cityHtml = !empty($escapedCity) ? "<p class=\"text-xs text-slate-500\">{$escapedCity}</p>" : '';

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Website Not Published Yet - {$escapedName}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-6 text-slate-800 font-sans">
    <div class="max-w-md w-full bg-white rounded-3xl p-8 border border-slate-200 text-center space-y-5 shadow-sm">
        <div class="w-16 h-16 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-3xl mx-auto">
            🚧
        </div>
        <div class="space-y-1">
            <h1 class="text-xl font-bold text-slate-900 font-serif">{$escapedName}</h1>
            {$cityHtml}
        </div>
        <div class="bg-amber-50 rounded-xl p-4 text-xs text-amber-900 leading-relaxed border border-amber-200">
            This business website is currently in draft preparation and has not yet been published by the owner.
        </div>
        <div class="pt-2">
            <a href="{$backUrl}" class="inline-flex px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs transition">
                &larr; Back to SupperSite Directory
            </a>
        </div>
    </div>
</body>
</html>
HTML;
    }

    protected function cleanObsoleteDirectories(string $dest, array $activeSlugs): void
    {
        // Clean docs/sites/*
        if (File::isDirectory("{$dest}/sites")) {
            foreach (File::directories("{$dest}/sites") as $dir) {
                $dirName = basename($dir);
                if (!isset($activeSlugs[$dirName])) {
                    File::deleteDirectory($dir);
                    $this->info("  ↳ Removed obsolete directory: docs/sites/{$dirName}");
                }
            }
        }

        // Clean docs/* (top-level aliases)
        if (File::isDirectory($dest)) {
            $protected = ['sites', 'storage', '.git'];
            foreach (File::directories($dest) as $dir) {
                $dirName = basename($dir);
                if (!in_array($dirName, $protected) && !isset($activeSlugs[$dirName])) {
                    File::deleteDirectory($dir);
                    $this->info("  ↳ Removed obsolete directory: docs/{$dirName}");
                }
            }
        }
    }
}
