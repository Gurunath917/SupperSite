<?php

namespace App\Services;

use Exception;
use Smalot\PdfParser\Parser;

class PdfParserService
{
    protected Parser $parser;

    public function __construct(?Parser $parser = null)
    {
        $this->parser = $parser ?? new Parser();
    }

    /**
     * Extract text and page count from a PDF file.
     */
    public function parse(string $filePath): array
    {
        if (!file_exists($filePath)) {
            return [
                'success' => false,
                'text' => null,
                'page_count' => 0,
                'error' => "File does not exist: {$filePath}",
            ];
        }

        try {
            $pdf = $this->parser->parseFile($filePath);
            $pages = $pdf->getPages();
            $pageCount = count($pages);
            $text = $pdf->getText();

            // Clean up and normalize whitespace
            $normalized = preg_replace("/[ \t]+/", ' ', $text);
            $normalized = preg_replace("/[\r\n]+/", "\n", $normalized);
            $normalized = trim($normalized);

            if (empty($normalized)) {
                return [
                    'success' => true,
                    'text' => '',
                    'page_count' => $pageCount,
                    'warning' => 'PDF was parsed but contained no extractable text. It may contain scanned images or raster graphics.',
                ];
            }

            return [
                'success' => true,
                'text' => $normalized,
                'page_count' => $pageCount,
                'error' => null,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'text' => null,
                'page_count' => 0,
                'error' => 'PDF Parsing failed: ' . $e->getMessage(),
            ];
        }
    }
}
