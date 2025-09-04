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

class AdminUpdateTagsControllerTest extends WebTestCase
{
    public function testShowsButtonsOnIndex(): void
    {
        [$client] = $this->createClientWithPhoto();

        $client->request('GET', '/admin/update-tags');

        self::assertResponseIsSuccessful();
        $this->assertSelectorTextContains('form[action="/admin/update-tags/update"] button', 'Update');
        self::assertStringContainsString('Redo', $client->getResponse()->getContent());
        $this->assertSelectorNotExists('form[action="/admin/update-tags/confirm"] button');
    }

    public function testDisplaysLogsAndConfirmOnUpdate(): void
    {
        [$client] = $this->createClientWithPhoto();

        $data = ['output' => [[ 'content' => [[ 'type' => 'output_text', 'text' => json_encode(['tags' => ['tag1']]) ]] ]]];
        $httpClient = new MockHttpClient([new MockResponse(json_encode($data), ['http_code' => 200])]);
        $tagger = new ImageTagger($httpClient, 'key', 'gpt-5', 'https://api.openai.com', 5, 12, 'fr');
        static::getContainer()->set(ImageTagger::class, $tagger);

        $client->request('POST', '/admin/update-tags/update');

        self::assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.form-control', 'Connection to OpenAI service');
        $this->assertSelectorExists('form[action="/admin/update-tags/confirm"] button');
    }

    public function testDisplaysErrorLogsWhenTaggingFails(): void
    {
        [$client] = $this->createClientWithPhoto();

        $httpClient = new MockHttpClient([new MockResponse('error', ['http_code' => 500])]);
        $tagger = new ImageTagger($httpClient, 'key', 'gpt-5', 'https://api.openai.com', 5, 12, 'fr');
        static::getContainer()->set(ImageTagger::class, $tagger);

        $client->request('POST', '/admin/update-tags/update');

        self::assertResponseIsSuccessful();
        $this->assertSelectorExists('.text-danger');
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
