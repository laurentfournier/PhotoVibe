<?php

declare(strict_types=1);

namespace App\Service;

use InvalidArgumentException;
use RuntimeException;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * ImageTagger
 *
 * Analyzes an image via OpenAI Responses API and returns a normalized list of tags.
 * - Uses Structured Outputs (text.format = json_schema) to force valid JSON.
 * - Accepts a local absolute path, builds a data: URL, and posts it as input_image.
 * - Retries on 429/insufficient_quota with exponential backoff.
 */
final class ImageTagger
{
    public function __construct(
        private readonly HttpClientInterface $http,
        private readonly string $apiKey,
        private readonly string $model,
        private readonly string $baseUrl,
        private readonly int $minItems,
        private readonly int $maxItems,
        private readonly string $defaultLang,
    ) {
        if ($this->minItems < 1 || $this->maxItems < $this->minItems) {
            throw new InvalidArgumentException('Invalid min/max items configuration.');
        }
    }

    /**
     * Analyze an image and return normalized, unique tags.
     *
     * @param string $absoluteImagePath Path to an existing local image file
     * @param string $lang              Output language for tags (e.g., 'fr', 'en')
     * @param int|null $maxOutputTokens Optional token cap for the response
     * @return string[]                 Lowercased, deduplicated keywords
     */
    public function analyze(string $absoluteImagePath, string $lang = null, ?int $maxOutputTokens = 200): array
    {
        $lang ??= $this->defaultLang;

        if (!is_file($absoluteImagePath)) {
            throw new InvalidArgumentException(sprintf('Image file not found: %s', $absoluteImagePath));
        }

        $mime = $this->detectMime($absoluteImagePath);
        $bytes = (string) file_get_contents($absoluteImagePath);
        if ($bytes === '') {
            throw new InvalidArgumentException('Image file is empty or unreadable.');
        }

        $dataUrl = $this->toDataUrl($bytes, $mime);
        $instruction = $this->buildInstruction($lang);
        $payload = $this->buildPayload($instruction, $dataUrl, $maxOutputTokens);

        $response = $this->requestWithRetry('POST', rtrim($this->baseUrl, '/') . '/v1/responses', [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type'  => 'application/json',
            ],
            'json' => $payload,
        ]);

        $status = $response->getStatusCode();
        $body = $response->toArray(false);

        if ($status < 200 || $status >= 300) {
            $snippet = substr(json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 0, 400);
            throw new RuntimeException('OpenAI error HTTP ' . $status . ': ' . $snippet);
        }

        $tags = $this->extractTags($body); // <— NEW: directly returns an array of tags
        $tags = $this->normalizeTags($tags);
        if (count($tags) > $this->maxItems) {
            $tags = array_slice($tags, 0, $this->maxItems);
        }
        return $tags;

        $tags = $this->normalizeTags($decoded['tags']);

        // Enforce min/max after normalization
        if (count($tags) < $this->minItems) {
            // Not fatal; return what we have, but you may prefer to throw.
        }
        if (count($tags) > $this->maxItems) {
            $tags = array_slice($tags, 0, $this->maxItems);
        }

        return $tags;
    }

    /** Build the concise tagging instruction in the requested language. */
    private function buildInstruction(string $lang): string
    {
        $lang = trim($lang) !== '' ? $lang : 'en';
        return sprintf(
            'Return only JSON that matches the schema. Produce %s keywords. Provide %d–%d short, lowercased, single- or hyphenated words that describe the visible content. Avoid people names unless clearly present. No sentences.',
            $lang,
            $this->minItems,
            $this->maxItems
        );
    }

    /** Build the Responses API payload using text.format (json_schema). */
    // Drop-in patches for your ImageTagger service
    // - Supports Responses API outputs that return either TEXT or JSON content blocks
    // - Removes unsupported `uniqueItems` from schema (keep dedupe in PHP)
    // - Improves diagnostics when extraction fails

    // 1) Replace your buildPayload() with this version (note: no `uniqueItems`)
    private function buildPayload(string $instruction, string $dataUrl, ?int $maxOutputTokens): array
    {
        $payload = [
            'model' => $this->model,
            'input' => [[
                'role' => 'user',
                'content' => [
                    ['type' => 'input_text', 'text' => $instruction],
                    ['type' => 'input_image', 'image_url' => $dataUrl], // must be a string in Responses API
                ],
            ]],
            'text' => [
                'format' => [
                    'type' => 'json_schema',
                    'name' => 'tags_schema',
                    'strict' => true,
                    'schema' => [
                        'type' => 'object',
                        'additionalProperties' => false,
                        'required' => ['tags'],
                        'properties' => [
                            'tags' => [
                                'type' => 'array',
                                'minItems' => $this->minItems,
                                'maxItems' => $this->maxItems,
                                'items' => [
                                    'type' => 'string',
                                    'minLength' => 1,
                                    'maxLength' => 30,
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        // if (is_int($maxOutputTokens) && $maxOutputTokens > 0) {
        //     $payload['max_output_tokens'] = $maxOutputTokens;
        // }

        return $payload;
    }

    /** Extracts the JSON string from the Responses API body. */
    // 3) Add this new extractor. It supports both TEXT and JSON content blocks
    private function extractTags(array $body): array
    {
        // a) If SDK/HTTP returns an already-parsed object under a known field
        if (isset($body['output_parsed'])) {
            $parsed = $body['output_parsed'];
            if (is_array($parsed)) {
                // Some responses return a single object; others return an array of objects
                if (isset($parsed['tags']) && is_array($parsed['tags'])) {
                    return $parsed['tags'];
                }
                if (isset($parsed[0]['tags']) && is_array($parsed[0]['tags'])) {
                    return $parsed[0]['tags'];
                }
            }
        }

        // b) Standard Responses API structure: iterate over content blocks
        if (isset($body['output']) && is_array($body['output'])) {
            foreach ($body['output'] as $block) {
                if (!isset($block['content']) || !is_array($block['content'])) {
                    continue;
                }
                foreach ($block['content'] as $c) {
                    // content item can be { type: 'json', json: { ... } }
                    if (($c['type'] ?? null) === 'json' && isset($c['json'])) {
                        $json = $c['json'];
                        if (is_array($json) && isset($json['tags']) && is_array($json['tags'])) {
                            return $json['tags'];
                        }
                        if (is_string($json) && $json !== '') {
                            $decoded = json_decode($json, true);
                            if (is_array($decoded) && isset($decoded['tags']) && is_array($decoded['tags'])) {
                                return $decoded['tags'];
                            }
                        }
                    }
                    // or { type: 'output_text', text: '{"tags":[...]}' }
                    if (isset($c['text']) && is_string($c['text']) && $c['text'] !== '') {
                        $decoded = json_decode($c['text'], true);
                        if (is_array($decoded) && isset($decoded['tags']) && is_array($decoded['tags'])) {
                            return $decoded['tags'];
                        }
                    }
                }
            }
        }

        // c) Fallbacks used by some responses
        if (isset($body['output_text']) && is_string($body['output_text']) && $body['output_text'] !== '') {
            $decoded = json_decode($body['output_text'], true);
            if (is_array($decoded) && isset($decoded['tags']) && is_array($decoded['tags'])) {
                return $decoded['tags'];
            }
        }

        // d) If we get here, surface a helpful diagnostic
        $snippet = substr(json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 0, 800);
        throw new \RuntimeException('Unable to extract tags from AI response. Body snippet: ' . $snippet);
    }

    /** Detects MIME type (restrict to safe image types). */
    private function detectMime(string $path): string
    {
        $fi = new \finfo(\FILEINFO_MIME_TYPE);
        $mime = (string) $fi->file($path);
        $allowed = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($mime, $allowed, true)) {
            throw new InvalidArgumentException('Unsupported image mime type: ' . $mime);
        }
        return $mime;
    }

    /** Builds a data: URL from raw bytes and a MIME type. */
    private function toDataUrl(string $bytes, string $mime): string
    {
        return 'data:' . $mime . ';base64,' . base64_encode($bytes);
    }

    /** Normalizes, trims, lowercases and deduplicates incoming tags. */
    private function normalizeTags(array $tags): array
    {
        $set = [];
        foreach ($tags as $t) {
            if (!is_string($t)) continue;
            $t = trim(mb_strtolower($t));
            $t = preg_replace('/\s+/u', ' ', $t);
            if ($t === '' || mb_strlen($t) > 30) continue;
            $set[$t] = true; // dedupe
        }
        return array_keys($set);
    }

    /**
     * Executes an HTTP request with bounded exponential backoff on 429/insufficient_quota.
     */
    private function requestWithRetry(string $method, string $url, array $options, int $maxRetries = 3)
    {
        $attempt = 0;
        $delayMs = 250;

        while (true) {
            $attempt++;
            try {
                $response = $this->http->request($method, $url, $options);
                $status = $response->getStatusCode();

                if ($status === 429) {
                    if ($attempt > $maxRetries) {
                        return $response; // let caller handle error body
                    }
                } else {
                    // For non-429 statuses, still check if body encodes insufficient_quota
                    $peek = $response->toArray(false);
                    $code = $peek['error']['code'] ?? null;
                    if ($code !== 'insufficient_quota') {
                        return $response;
                    }
                    if ($attempt > $maxRetries) {
                        return $response; // give up
                    }
                }
            } catch (TransportExceptionInterface | ClientExceptionInterface | RedirectionExceptionInterface | ServerExceptionInterface $e) {
                if ($attempt > $maxRetries) {
                    throw $e;
                }
            }

            // Exponential backoff with jitter
            usleep(($delayMs + random_int(0, 100)) * 1000);
            $delayMs *= 2;
        }
    }
}
