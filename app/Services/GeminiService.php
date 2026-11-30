<?php

namespace App\Services;

use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\RequestOptions;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;

class GeminiService
{
    protected ?string $apiKey;
    protected string $model;
    protected Client $client;

    public function __construct(?string $apiKey = null, ?string $model = null, ?Client $client = null)
    {
        $this->apiKey = $apiKey ?? Config::get('services.gemini.api_key');
        $this->model = $model ?? Config::get('services.gemini.model', 'gemini-3.5-flash-lite');
        $caBundle = file_exists(base_path('cacert.pem')) ? base_path('cacert.pem') : true;

        $this->client = $client ?? new Client([
            RequestOptions::TIMEOUT => 20.0,
            RequestOptions::CONNECT_TIMEOUT => 8.0,
            RequestOptions::VERIFY => $caBundle,
        ]);
    }

    public function isConfigured(): bool
    {
        return !empty($this->apiKey) && $this->apiKey !== 'your_gemini_key';
    }

    /**
     * Generate content with Gemini API requesting structured JSON output.
     */
    public function generateStructuredJson(string $systemPrompt, string $userPrompt): array
    {
        if (!$this->isConfigured()) {
            throw new Exception('GEMINI_API_KEY is not configured in .env.');
        }

        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:generateContent?key={$this->apiKey}";

        try {
            $response = $this->client->post($endpoint, [
                RequestOptions::JSON => [
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [
                                ['text' => $systemPrompt . "\n\n" . $userPrompt],
                            ],
                        ],
                    ],
                    'generationConfig' => [
                        'responseMimeType' => 'application/json',
                        'temperature' => 0.1, // Low temperature for high factual precision
                    ],
                ],
            ]);

            $body = json_decode((string) $response->getBody(), true);
            $rawText = $body['candidates'][0]['content']['parts'][0]['text'] ?? '{}';

            $decoded = json_decode($rawText, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                // Try cleaning markdown ticks if present
                $clean = preg_replace('/^```(?:json)?\s*/i', '', trim($rawText));
                $clean = preg_replace('/\s*```$/i', '', $clean);
                $decoded = json_decode($clean, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new Exception('Gemini response was not valid JSON: ' . substr($rawText, 0, 200));
                }
            }

            return $decoded;
        } catch (Exception $e) {
            Log::error('Gemini API call failed: ' . $e->getMessage());
            throw $e;
        }
    }
}
