<?php
namespace App\Tests\Controller;

use App\Entity\Colorimetry;
use App\Entity\Location;
use App\Entity\Photo;
use App\Entity\Type;
use App\Entity\User;
use App\Service\ImageTagger;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class AdminPhotosUpdateTagsControllerTest extends WebTestCase
{
    public function testShowsButtonsOnIndex(): void
    {
        [$client] = $this->createClientWithPhoto();

        $client->request('GET', '/admin/photos');

        self::assertResponseIsSuccessful();
        $this->assertSelectorExists('button#update-tags-selected');
        $this->assertSelectorExists('button.update-tags-btn');
    }

    public function testUpdateTagsAddsTag(): void
    {
        [$client, $photo] = $this->createClientWithPhoto();

        $data = ['output' => [[ 'content' => [[ 'type' => 'output_text', 'text' => json_encode(['tags' => ['tag1']]) ]] ]]];
        $httpClient = new MockHttpClient([new MockResponse(json_encode($data), ['http_code' => 200])]);
        $tagger = new ImageTagger($httpClient, 'key', 'gpt-5', 'https://api.openai.com', 5, 12, 'fr');
        static::getContainer()->set(ImageTagger::class, $tagger);

        $client->request('POST', '/admin/photo/'.$photo->getId().'/update-tags');

        self::assertResponseIsSuccessful();

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->clear();
        $updatedPhoto = $em->getRepository(Photo::class)->find($photo->getId());
        self::assertCount(1, $updatedPhoto->getPhotoTags());
        self::assertSame('tag1', $updatedPhoto->getPhotoTags()->first()->getTag()->getWord());
    }

    /**
     * @return array{0: KernelBrowser, 1: Photo}
     */
    private function createClientWithPhoto(): array
    {
        /** @var KernelBrowser $client */
        $client = static::createClient();
        $container = static::getContainer();
        /** @var EntityManagerInterface $em */
        $em = $container->get(EntityManagerInterface::class);

        $schemaTool = new \Doctrine\ORM\Tools\SchemaTool($em);
        $schemaTool->createSchema($em->getMetadataFactory()->getAllMetadata());

        $imgPath = $container->getParameter('kernel.project_dir').'/dummy.png';
        file_put_contents($imgPath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR4nGNgYAAAAAMAASsJTYQAAAAASUVORK5CYII='));

        $user = (new User())
            ->setFName('Admin')
            ->setLName('User')
            ->setEmail('admin@example.com')
            ->setRoles(['ROLE_ADMINISTRATOR'])
            ->setLastConnection(new \DateTime())
            ->setPassword('test');
        $em->persist($user);

        $type = (new Type())->setName('type');
        $location = (new Location())->setCountry('country');
        $color = (new Colorimetry())->setType('color');
        $em->persist($type);
        $em->persist($location);
        $em->persist($color);

        $photo = (new Photo())
            ->setType($type)
            ->setLocation($location)
            ->setColorimetry($color)
            ->setFilePath('dummy.png')
            ->setUploadDate(new \DateTime());
        $em->persist($photo);

        $em->flush();

        $client->loginUser($user);

        return [$client, $photo];
    }
}
