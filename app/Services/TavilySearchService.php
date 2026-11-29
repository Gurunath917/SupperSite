<?php

namespace App\Services;

use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\RequestOptions;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;

class TavilySearchService
{
    protected ?string $apiKey;
    protected Client $client;

    public function __construct(?string $apiKey = null, ?Client $client = null)
    {
        $this->apiKey = $apiKey ?? Config::get('services.tavily.api_key');
        $this->client = $client ?? new Client([
            RequestOptions::TIMEOUT => 15.0,
            RequestOptions::VERIFY => $this->resolveSslVerifyOption(),
        ]);
    }

    /**
     * Resolve SSL verification option to prevent Windows cURL error 60.
     */
    protected function resolveSslVerifyOption(): bool|string
    {
        // 1. Explicit environment toggle if defined
        $envVerify = env('CURL_SSL_VERIFY');
        if ($envVerify !== null) {
            return filter_var($envVerify, FILTER_VALIDATE_BOOLEAN);
        }

        // 2. Local project CA bundle
        $localCa = base_path('cacert.pem');
        if (file_exists($localCa)) {
            return $localCa;
        }

        // 3. System php.ini CA configuration
        if (!empty(ini_get('curl.cainfo')) && file_exists(ini_get('curl.cainfo'))) {
            return true;
        }

        // 4. Known Windows Git CA bundles
        $knownBundles = [
            'C:\\Program Files\\Git\\mingw64\\etc\\ssl\\certs\\ca-bundle.crt',
            'C:\\Program Files\\Git\\usr\\ssl\\certs\\ca-bundle.crt',
        ];
        foreach ($knownBundles as $bundle) {
            if (file_exists($bundle)) {
                return $bundle;
            }
        }

        // 5. Fallback for local development environments on Windows
        return app()->environment('production') ? true : false;
    }

    public function isConfigured(): bool
    {
        return !empty($this->apiKey);
    }

    /**
     * Search Tavily for candidate business pages.
     * Candidate results start unselected because multiple businesses may share a name.
     */
    public function searchBusiness(string $businessName, string $city): array
    {
        if (!$this->isConfigured()) {
            return [
                'enabled' => false,
                'results' => [],
                'message' => 'Tavily API key is not configured. Manual URL submission and file uploads are active.',
            ];
        }

        $query = "{$businessName} {$city} restaurant menu contact";

        try {
            $response = $this->client->post('https://api.tavily.com/search', [
                RequestOptions::JSON => [
                    'api_key' => $this->apiKey,
                    'query' => $query,
                    'search_depth' => 'basic',
                    'include_raw_content' => false,
                    'max_results' => 5,
                ],
            ]);

            $body = json_decode((string) $response->getBody(), true);
            $rawResults = $body['results'] ?? [];

            $candidates = [];
            foreach ($rawResults as $res) {
                $candidates[] = [
                    'title' => $res['title'] ?? 'Candidate Source',
                    'url' => $res['url'] ?? '',
                    'content' => $res['content'] ?? '',
                    'score' => $res['score'] ?? 0.0,
                ];
            }

            return [
                'enabled' => true,
                'results' => $candidates,
                'message' => count($candidates) . ' candidate web results found. Please select only the sources that match your specific business.',
            ];
        } catch (Exception $e) {
            Log::warning('Tavily search request failed: ' . $e->getMessage());
            return [
                'enabled' => true,
                'results' => [],
                'error' => 'Tavily search request failed: ' . $e->getMessage(),
            ];
        }
    }
}
