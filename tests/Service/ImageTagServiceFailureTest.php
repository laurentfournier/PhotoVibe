<?php
namespace App\Tests\Service;

use App\AI\ImageContentFactory;
use App\Service\ImageTagService;
use Monolog\Logger;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class ImageTagServiceFailureTest extends TestCase
{
    public function testMissingImageThrows(): void
    {
        $mock = new MockHttpClient([
            new MockResponse(json_encode(['model'=>'gpt-5','output_text'=>'x']), ['http_code' => 200]),
        ]);
        $svc = new ImageTagService($mock, new ImageContentFactory(), 'sk-test', new Logger('test'));

        $this->expectException(\InvalidArgumentException::class);
        $svc->generateTagsFromImage('/no/such/file.png');
    }
}
