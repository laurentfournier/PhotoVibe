<?php

namespace App\Tests\Controller;

use App\Controller\AdminPhotosController;
use App\Entity\Colorimetry;
use App\Entity\Location;
use App\Entity\Photo;
use App\Entity\Type;
use App\Service\ImageTagger;
use App\Service\TagManager;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class AdminPhotosControllerTest extends KernelTestCase
{
    public function testProcessTagUpdateReturnsErrorWhenNoTags(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        /** @var EntityManagerInterface $em */
        $em = $container->get(EntityManagerInterface::class);

        $schemaTool = new SchemaTool($em);
        $schemaTool->createSchema($em->getMetadataFactory()->getAllMetadata());

        $type = (new Type())->setName('type');
        $location = (new Location())->setCountry('country');
        $color = (new Colorimetry())->setType('color');
        $em->persist($type);
        $em->persist($location);
        $em->persist($color);

        $imgPath = $container->getParameter('kernel.project_dir').'/dummy.png';
        file_put_contents($imgPath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR4nGNgYAAAAAMAASsJTYQAAAAASUVORK5CYII='));

        $photo = (new Photo())
            ->setType($type)
            ->setLocation($location)
            ->setColorimetry($color)
            ->setFilePath('dummy.png')
            ->setUploadDate(new \DateTime());
        $em->persist($photo);
        $em->flush();

        $data = ['output' => [[ 'content' => [[ 'type' => 'output_text', 'text' => json_encode(['tags' => []]) ]] ]]];
        $httpClient = new MockHttpClient([new MockResponse(json_encode($data), ['http_code' => 200])]);
        $tagger = new ImageTagger($httpClient, 'key', 'gpt-5', 'https://api.openai.com', 5, 12, 'fr');
        /** @var TagManager $tagManager */
        $tagManager = $container->get(TagManager::class);

        $controller = new AdminPhotosController();
        $controller->setContainer($container);
        $ref = new \ReflectionClass(AdminPhotosController::class);
        $method = $ref->getMethod('processTagUpdate');
        $method->setAccessible(true);
        [$logs, $results, $errors] = $method->invoke($controller, [$photo], $tagger, $tagManager);

        self::assertEmpty($results);
        self::assertNotEmpty($errors);
    }
}
