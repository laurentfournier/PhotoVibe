<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\ImageTagger;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class ImageTaggerTest extends TestCase
{
    private string $image;

    protected function setUp(): void
    {
        $this->image = tempnam(sys_get_temp_dir(), 'img') . '.png';
        file_put_contents($this->image, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR4nGNgYAAAAAMAASsJTYQAAAAASUVORK5CYII='));
    }

    protected function tearDown(): void
    {
        @unlink($this->image);
    }

    public function testAnalyzeReturnsNormalizedTags(): void
    {
        $data = [
            'output' => [[
                'content' => [[
                    'type' => 'output_text',
                    'text' => json_encode(['tags' => ['Cat', ' animal ']]),
                ]],
            ]],
        ];
        $client = new MockHttpClient([new MockResponse(json_encode($data), ['http_code' => 200])]);
        $service = new ImageTagger($client, 'key', 'gpt-5', 'https://api.openai.com', 5, 12, 'en');

        $tags = $service->analyze($this->image, 'en');
        self::assertSame(['cat', 'animal'], $tags);
    }

    public function testRetryOn429(): void
    {
        $data = [
            'output' => [[
                'content' => [[
                    'type' => 'output_text',
                    'text' => json_encode(['tags' => ['one']]),
                ]],
            ]],
        ];
        $responses = [
            new MockResponse('', ['http_code' => 429]),
            new MockResponse(json_encode($data), ['http_code' => 200]),
        ];
        $client = new MockHttpClient($responses);
        $service = new ImageTagger($client, 'key', 'gpt-5', 'https://api.openai.com', 5, 12, 'en');

        $tags = $service->analyze($this->image, 'en');
        self::assertSame(['one'], $tags);
    }

    public function testPayloadUsesJsonSchemaFormat(): void
    {
        $data = [
            'output' => [[
                'content' => [[
                    'type' => 'output_text',
                    'text' => json_encode(['tags' => []]),
                ]],
            ]],
        ];

        $testCase = $this;
        $client = new MockHttpClient(function (string $method, string $url, array $options) use ($testCase, $data) {
            $payload = json_decode($options['body'] ?? '{}', true);
            $testCase->assertSame('json_schema', $payload['text']['format']['type'] ?? null);
            $testCase->assertArrayHasKey('schema', $payload['text']['format']);

            return new MockResponse(json_encode($data), ['http_code' => 200]);
        });

        $service = new ImageTagger($client, 'key', 'gpt-5', 'https://api.openai.com', 5, 12, 'en');
        $service->analyze($this->image, 'en');
    }
}
