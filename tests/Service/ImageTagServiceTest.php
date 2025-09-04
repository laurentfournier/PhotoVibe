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

class ImageTagServiceTest extends TestCase
{
    public function testGenerateTagsSuccess(): void
    {
        $apiPayload = [
            'model' => 'gpt-5',
            'usage' => ['input_tokens' => 100, 'output_tokens' => 10, 'total_tokens' => 110],
            'output_text' => 'cat, portrait, pet, whiskers, feline',
        ];
        $capturedPayload = null;
        $mock = new MockHttpClient(
            function (string $method, string $url, array $options) use (&$capturedPayload, $apiPayload) {
                $capturedPayload = json_decode($options['body'] ?? 'null', true);
                return new MockResponse(json_encode($apiPayload), ['http_code' => 200]);
            }
        );

        $testHandler = new TestHandler();
        $logger = new Logger('test', [$testHandler]);

        $svc = new ImageTagService($mock, new ImageContentFactory(), 'sk-test', $logger);

        $img = ImageTestHelper::createTinyPng();
        $tags = $svc->generateTagsFromImage($img, 10);

        $this->assertSame(['cat','portrait','pet','whiskers','feline'], $tags);
        $this->assertTrue($testHandler->hasInfoThatContains('ImageTagService tags'));
        $this->assertIsArray($capturedPayload);
        $this->assertSame(80, $capturedPayload['max_output_tokens']);
        $this->assertArrayNotHasKey('temperature', $capturedPayload);
    }
}
