<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Service\ImageTagger;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class PhotoControllerTest extends WebTestCase
{
    private string $image;
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->image = tempnam(sys_get_temp_dir(), 'img') . '.png';
        file_put_contents($this->image, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR4nGNgYAAAAAMAASsJTYQAAAAASUVORK5CYII='));

        $container = static::getContainer();
        $em = $container->get(EntityManagerInterface::class);
        $schemaTool = new SchemaTool($em);
        $schemaTool->createSchema($em->getMetadataFactory()->getAllMetadata());

        $data = ['output' => [[ 'content' => [[ 'type' => 'output_text', 'text' => json_encode(['tags'=>['foo','bar']]) ]] ]]];
        $httpClient = new MockHttpClient([new MockResponse(json_encode($data), ['http_code'=>200])]);
        $tagger = new ImageTagger($httpClient, 'key', 'gpt-5', 'https://api.openai.com', 5, 12, 'en');
        $container->set(ImageTagger::class, $tagger);
    }

    protected function tearDown(): void
    {
        @unlink($this->image);
        parent::tearDown();
    }

    public function testUploadCreatesPhotoAndTags(): void
    {
        $uploaded = new UploadedFile($this->image, 'test.png', 'image/png', null, true);
        $this->client->request('POST', '/upload', ['lang' => 'fr'], ['image' => $uploaded]);

        $response = $this->client->getResponse();
        self::assertSame(200, $response->getStatusCode());
        $json = json_decode($response->getContent(), true);
        self::assertArrayHasKey('photo_id', $json);
        self::assertSame(['foo','bar'], $json['tags']);

        $em = static::getContainer()->get(EntityManagerInterface::class);
        self::assertSame(1, $em->getRepository('App\\Entity\\Photo')->count([]));
        self::assertSame(2, $em->getRepository('App\\Entity\\Tag')->count([]));
    }
}
