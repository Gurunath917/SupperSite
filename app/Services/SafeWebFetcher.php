<?php

namespace App\Services;

use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\RequestOptions;
use Illuminate\Support\Str;

class SafeWebFetcher
{
    /**
     * Social platforms known to aggressively block automated scraping.
     */
    protected const SOCIAL_DOMAINS = [
        'instagram.com',
        'facebook.com',
        'fb.com',
        'tiktok.com',
        'twitter.com',
        'x.com',
        'linkedin.com',
        'threads.net',
    ];

    protected Client $client;

    public function __construct(?Client $client = null)
    {
        $caBundle = file_exists(base_path('cacert.pem')) ? base_path('cacert.pem') : true;

        $this->client = $client ?? new Client([
            RequestOptions::TIMEOUT => 12.0,
            RequestOptions::CONNECT_TIMEOUT => 6.0,
            RequestOptions::ALLOW_REDIRECTS => false, // STRICT SSRF requirement: redirects disabled
            RequestOptions::HEADERS => [
                'User-Agent' => 'SupperSiteAI-Bot/1.0 (+http://127.0.0.1:8000; public business research)',
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            ],
            RequestOptions::VERIFY => $caBundle,
        ]);
    }

    /**
     * Determine if a hostname or domain belongs to a blocked social platform.
     */
    public function isSocialPlatform(string $host): bool
    {
        $host = strtolower(trim($host));
        foreach (self::SOCIAL_DOMAINS as $domain) {
            if ($host === $domain || str_ends_with($host, '.' . $domain)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Check if an IP address is private, loopback, or reserved (SSRF guard).
     */
    public function isPrivateOrReservedIp(string $ip): bool
    {
        // FILTER_FLAG_NO_PRIV_RANGE: fails if IP is in RFC 1918 (10.0.0.0/8, 172.16.0.0/12, 192.168.0.0/16)
        // FILTER_FLAG_NO_RES_RANGE: fails if IP is in reserved ranges (0.0.0.0/8, 127.0.0.0/8, 169.254.0.0/16, 224.0.0.0/4, etc.)
        $validPublicIpv4 = filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );

        if (!$validPublicIpv4) {
            // Check for IPv6 public
            $validPublicIpv6 = filter_var(
                $ip,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_IPV6 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            );
            if (!$validPublicIpv6) {
                return true;
            }
        }

        return false;
    }

    /**
     * Validate URL scheme, host, DNS, and SSRF restrictions.
     */
    public function validateUrl(string $url): array
    {
        $parts = parse_url($url);

        if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
            return [
                'safe' => false,
                'is_social' => false,
                'error' => 'Invalid URL structure. Must include scheme and host (e.g. https://example.com).',
            ];
        }

        $scheme = strtolower($parts['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            return [
                'safe' => false,
                'is_social' => false,
                'error' => 'Only HTTP and HTTPS URLs are permitted.',
            ];
        }

        $host = strtolower($parts['host']);

        // Check social platform block
        if ($this->isSocialPlatform($host)) {
            return [
                'safe' => false,
                'is_social' => true,
                'error' => 'Social media platform (' . $host . ') blocks automated scrapers. Please upload a screenshot, PDF menu, or type details directly.',
            ];
        }

        // Resolve DNS
        $ips = @dns_get_record($host, DNS_A + DNS_AAAA);
        if (empty($ips)) {
            // Fallback to gethostbynamel
            $ipv4s = @gethostbynamel($host);
            if (empty($ipv4s)) {
                return [
                    'safe' => false,
                    'is_social' => false,
                    'error' => "Unable to resolve hostname '{$host}'. Check domain spelling or connection.",
                ];
            }
            $targetIps = $ipv4s;
        } else {
            $targetIps = [];
            foreach ($ips as $record) {
                if (isset($record['ip'])) $targetIps[] = $record['ip'];
                if (isset($record['ipv6'])) $targetIps[] = $record['ipv6'];
            }
        }

        // Validate each resolved IP against private / loopback ranges
        foreach ($targetIps as $ip) {
            if ($this->isPrivateOrReservedIp($ip)) {
                return [
                    'safe' => false,
                    'is_social' => false,
                    'error' => "SSRF Protection: Host '{$host}' resolves to private or reserved IP address ({$ip}). Fetch blocked.",
                ];
            }
        }

        return [
            'safe' => true,
            'is_social' => false,
            'host' => $host,
            'ip' => $targetIps[0] ?? null,
            'error' => null,
        ];
    }

    /**
     * Best-effort HTML fetch with redirects disabled and size limit.
     */
    public function fetch(string $url): array
    {
        $validation = $this->validateUrl($url);
        if (!$validation['safe']) {
            return [
                'success' => false,
                'is_social' => $validation['is_social'] ?? false,
                'error' => $validation['error'],
                'content' => null,
                'title' => null,
                'status_code' => null,
            ];
        }

        try {
            $response = $this->client->get($url, [
                RequestOptions::ALLOW_REDIRECTS => false, // Strictly no redirects
            ]);

            $statusCode = $response->getStatusCode();
            if ($statusCode >= 300 && $statusCode < 400) {
                $location = $response->getHeaderLine('Location');
                return [
                    'success' => false,
                    'is_social' => false,
                    'error' => "Page returned HTTP redirect ({$statusCode}) to '{$location}'. Redirects are disabled for SSRF safety. Please provide the direct destination URL.",
                    'content' => null,
                    'title' => null,
                    'status_code' => $statusCode,
                ];
            }

            if ($statusCode !== 200) {
                return [
                    'success' => false,
                    'is_social' => false,
                    'error' => "HTTP request failed with status code {$statusCode}.",
                    'content' => null,
                    'title' => null,
                    'status_code' => $statusCode,
                ];
            }

            $rawHtml = (string) $response->getBody();
            // 4MB max
            if (strlen($rawHtml) > 4 * 1024 * 1024) {
                $rawHtml = substr($rawHtml, 0, 4 * 1024 * 1024);
            }

            $cleanText = $this->extractCleanText($rawHtml);
            $pageTitle = $this->extractTitle($rawHtml);

            return [
                'success' => true,
                'is_social' => false,
                'error' => null,
                'content' => $cleanText,
                'title' => $pageTitle,
                'status_code' => $statusCode,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'is_social' => false,
                'error' => 'Fetch failed: ' . $e->getMessage(),
                'content' => null,
                'title' => null,
                'status_code' => null,
            ];
        }
    }

    /**
     * Clean and extract readable text from HTML markup.
     */
    public function extractCleanText(string $html): string
    {
        // Strip scripts, styles, iframes, and svg
        $cleaned = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $html);
        $cleaned = preg_replace('/<style\b[^>]*>(.*?)<\/style>/is', '', $cleaned);
        $cleaned = preg_replace('/<noscript\b[^>]*>(.*?)<\/noscript>/is', '', $cleaned);
        $cleaned = preg_replace('/<iframe\b[^>]*>(.*?)<\/iframe>/is', '', $cleaned);
        $cleaned = preg_replace('/<svg\b[^>]*>(.*?)<\/svg>/is', '', $cleaned);

        // Replace headers and paragraph endings with newlines
        $cleaned = preg_replace('/<\/(h[1-6]|p|div|li|tr)>/i', "\n", $cleaned);
        $cleaned = preg_replace('/<br\s*\/?>/i', "\n", $cleaned);

        // Strip remaining tags
        $text = strip_tags($cleaned);

        // Decode HTML entities
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Normalize multiple spaces and multiple newlines
        $lines = explode("\n", $text);
        $cleanLines = [];
        foreach ($lines as $line) {
            $trimmed = trim(preg_replace('/\s+/', ' ', $line));
            if ($trimmed !== '') {
                $cleanLines[] = $trimmed;
            }
        }

        return implode("\n", $cleanLines);
    }

    /**
     * Extract <title> from HTML.
     */
    public function extractTitle(string $html): ?string
    {
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $matches)) {
            return trim(html_entity_decode(strip_tags($matches[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }
        return null;
    }
}
