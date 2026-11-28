<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Source;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SourceIngestionService
{
    protected SafeWebFetcher $fetcher;
    protected PdfParserService $pdfParser;
    protected TavilySearchService $tavily;

    public function __construct(
        SafeWebFetcher $fetcher,
        PdfParserService $pdfParser,
        TavilySearchService $tavily
    ) {
        $this->fetcher = $fetcher;
        $this->pdfParser = $pdfParser;
        $this->tavily = $tavily;
    }

    /**
     * Add and fetch a user-submitted URL with SSRF guards.
     */
    public function addUrlSource(Business $business, string $url): Source
    {
        $url = trim($url);
        $validation = $this->fetcher->validateUrl($url);

        if (!$validation['safe']) {
            if (!empty($validation['is_social'])) {
                return Source::create([
                    'business_id' => $business->id,
                    'type' => Source::TYPE_URL,
                    'title' => parse_url($url, PHP_URL_HOST) ?? 'Social Platform Profile',
                    'url' => $url,
                    'is_selected' => false,
                    'status' => Source::STATUS_UNAVAILABLE,
                    'failure_reason' => $validation['error'],
                ]);
            }

            return Source::create([
                'business_id' => $business->id,
                'type' => Source::TYPE_URL,
                'title' => parse_url($url, PHP_URL_HOST) ?? 'External Link',
                'url' => $url,
                'is_selected' => false,
                'status' => Source::STATUS_FAILED,
                'failure_reason' => $validation['error'],
            ]);
        }

        // Fetch URL content
        $fetchResult = $this->fetcher->fetch($url);

        if (!$fetchResult['success']) {
            return Source::create([
                'business_id' => $business->id,
                'type' => Source::TYPE_URL,
                'title' => parse_url($url, PHP_URL_HOST) ?? 'External Link',
                'url' => $url,
                'is_selected' => false,
                'status' => $fetchResult['is_social'] ? Source::STATUS_UNAVAILABLE : Source::STATUS_FAILED,
                'failure_reason' => $fetchResult['error'],
            ]);
        }

        return Source::create([
            'business_id' => $business->id,
            'type' => Source::TYPE_URL,
            'title' => $fetchResult['title'] ?: (parse_url($url, PHP_URL_HOST) ?: 'Website Link'),
            'url' => $url,
            'is_selected' => true, // Explicitly submitted by user
            'status' => Source::STATUS_PARSED,
            'raw_content' => $fetchResult['content'],
        ]);
    }

    /**
     * Ingest search results from Tavily as UNSELECTED candidates.
     */
    public function fetchTavilyCandidates(Business $business): array
    {
        $response = $this->tavily->searchBusiness($business->name, $business->city);

        if (empty($response['results'])) {
            return [
                'count' => 0,
                'message' => $response['message'] ?? ($response['error'] ?? 'No search results found.'),
            ];
        }

        $created = 0;
        foreach ($response['results'] as $candidate) {
            $existing = Source::where('business_id', $business->id)
                ->where('url', $candidate['url'])
                ->first();

            if (!$existing) {
                Source::create([
                    'business_id' => $business->id,
                    'type' => Source::TYPE_TAVILY,
                    'title' => $candidate['title'] ?? 'Candidate Search Result',
                    'url' => $candidate['url'],
                    'is_selected' => false, // STRICT REQUIREMENT: candidates start unselected!
                    'status' => Source::STATUS_CANDIDATE,
                    'raw_content' => $candidate['content'] ?? null,
                ]);
                $created++;
            }
        }

        return [
            'count' => $created,
            'message' => "{$created} candidate sources found. Review and select only matching sources.",
        ];
    }

    /**
     * Handle uploaded file (PDF or photo/image).
     * Bytes are stored in MySQL (sources.file_binary) AND mirrored to Laravel storage.
     */
    public function handleFileUpload(Business $business, UploadedFile $file): Source
    {
        $mime = $file->getMimeType();
        $originalName = $file->getClientOriginalName();
        $size = $file->getSize();
        $rawBytes = file_get_contents($file->getRealPath());

        // Mirror to Laravel public disk
        $path = $file->store("businesses/{$business->id}", 'public');

        if ($mime === 'application/pdf' || str_ends_with(strtolower($originalName), '.pdf')) {
            // PDF processing
            $parseResult = $this->pdfParser->parse($file->getRealPath());

            return Source::create([
                'business_id' => $business->id,
                'type' => Source::TYPE_PDF,
                'title' => $originalName,
                'is_selected' => true,
                'status' => $parseResult['success'] ? Source::STATUS_PARSED : Source::STATUS_FAILED,
                'failure_reason' => $parseResult['error'] ?? null,
                'raw_content' => $parseResult['text'] ?? null,
                'file_path' => $path,
                'file_binary' => $rawBytes, // Upload bytes persisted in MySQL
                'file_mime' => $mime,
                'file_size' => $size,
            ]);
        }

        // Image / Photo processing (JPEG, PNG, WebP, GIF)
        if (str_starts_with($mime, 'image/')) {
            return Source::create([
                'business_id' => $business->id,
                'type' => Source::TYPE_IMAGE,
                'title' => $originalName,
                'is_selected' => true,
                'status' => Source::STATUS_PARSED,
                'file_path' => $path,
                'file_binary' => $rawBytes, // Upload bytes persisted in MySQL
                'file_mime' => $mime,
                'file_size' => $size,
            ]);
        }

        // Generic text/document
        $text = @file_get_contents($file->getRealPath());
        return Source::create([
            'business_id' => $business->id,
            'type' => Source::TYPE_MANUAL,
            'title' => $originalName,
            'is_selected' => true,
            'status' => Source::STATUS_PARSED,
            'raw_content' => mb_convert_encoding($text, 'UTF-8', 'auto'),
            'file_path' => $path,
            'file_binary' => $rawBytes,
            'file_mime' => $mime,
            'file_size' => $size,
        ]);
    }

    /**
     * Owner selects or unselects a candidate source.
     * When selecting an unparsed candidate with a URL, we fetch its full content.
     */
    public function selectSource(Source $source, bool $isSelected): Source
    {
        $source->is_selected = $isSelected;

        if ($isSelected) {
            $source->status = Source::STATUS_SELECTED;

            // If it's a URL or search candidate without full content, fetch it now
            if (!empty($source->url) && empty($source->raw_content)) {
                $fetch = $this->fetcher->fetch($source->url);
                if ($fetch['success']) {
                    $source->raw_content = $fetch['content'];
                    if (empty($source->title) && !empty($fetch['title'])) {
                        $source->title = $fetch['title'];
                    }
                    $source->status = Source::STATUS_PARSED;
                } else {
                    $source->status = $fetch['is_social'] ? Source::STATUS_UNAVAILABLE : Source::STATUS_FAILED;
                    $source->failure_reason = $fetch['error'];
                }
            } else {
                $source->status = Source::STATUS_PARSED;
            }
        } else {
            if ($source->type === Source::TYPE_TAVILY) {
                $source->status = Source::STATUS_CANDIDATE;
            }
        }

        $source->save();
        return $source;
    }
}
