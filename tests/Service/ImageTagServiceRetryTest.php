<?php
namespace App\Tests\Service;

use App\AI\ImageContentFactory;
use App\Service\ImageTagService;
use App\Tests\Helper\ImageTestHelper;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class ImageTagServiceRetryTest extends TestCase
{
    public function testRetriesOn429ThenSucceeds(): void
    {
        $responses = [
            new MockResponse(json_encode(['error' => ['message' => 'rate limit']]), ['http_code' => 429]),
            new MockResponse(json_encode(['model' => 'gpt-5','output_text' => 'neon, night, rain']), ['http_code' => 200]),
        ];
        $mock = new MockHttpClient($responses);
        $logger = new Logger('test', [new TestHandler()]);

        $_ENV['OPENAI_MAX_RETRIES'] = '2';

        $svc = new ImageTagService($mock, new ImageContentFactory(), 'sk-test', $logger);

        $img = ImageTestHelper::createTinyPng();
        $tags = $svc->generateTagsFromImage($img);

        $this->assertSame(['neon','night','rain'], $tags);
    }
}
