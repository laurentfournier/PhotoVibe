<?php
namespace App\Tests\Service;

use App\AI\ImageContentFactory;
use App\Service\ImageTagService;
use App\Tests\Helper\ImageTestHelper;
use Monolog\Logger;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class ImageTagServiceQuotaTest extends TestCase
{
    public function testInsufficientQuotaThrowsImmediately(): void
    {
        $responses = [
            new MockResponse(
                json_encode(['error' => ['code' => 'insufficient_quota', 'message' => 'quota exceeded']]),
                ['http_code' => 429]
            ),
            new MockResponse(
                json_encode(['model' => 'gpt-5', 'output_text' => 'neon, night, rain']),
                ['http_code' => 200]
            ),
        ];
        $mock = new MockHttpClient($responses);
        $svc  = new ImageTagService($mock, new ImageContentFactory(), 'sk-test', new Logger('test'));

        $_ENV['OPENAI_MAX_RETRIES'] = '2';

        $img = ImageTestHelper::createTinyPng();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('insufficient_quota');

        try {
            $svc->generateTagsFromImage($img);
        } finally {
            unlink($img);
        }
    }
}
