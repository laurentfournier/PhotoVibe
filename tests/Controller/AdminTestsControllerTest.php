<?php
namespace App\Tests\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class AdminTestsControllerTest extends WebTestCase
{
    public function testListsAllTests(): void
    {
        $client = $this->createAdminClient();
        $client->request('GET', '/admin/tests');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('option[value="debug-openai-image.sh"]');
        self::assertSelectorExists('option[value="Service/ImageTagServiceTest.php"]');
    }

    public function testBashScriptRequiresImage(): void
    {
        $client = $this->createAdminClient();
        $client->request('POST', '/admin/tests', ['test' => 'debug-openai-image.sh']);

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('input[type="file"][name="image"]');
        self::assertStringContainsString(
            'No image provided.',
            $client->getResponse()->getContent()
        );
    }

    public function testBashScriptRunsWithoutApiKey(): void
    {
        putenv('OPENAI_API_KEY');
        $client = $this->createAdminClient();

        $imagePath = tempnam(sys_get_temp_dir(), 'img') . '.png';
        file_put_contents(
            $imagePath,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAAAAAA6fptVAAAAAnRSTlMA/1uRIrUAAAAMSURBVAjXY2AAAAACAAHiIbwzAAAAAElFTkSuQmCC')
        );
        $uploaded = new UploadedFile(
            $imagePath,
            'test.png',
            'image/png',
            null,
            true
        );

        $client->request(
            'POST',
            '/admin/tests',
            ['test' => 'debug-openai-image.sh'],
            ['image' => $uploaded]
        );

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Run tests', $client->getResponse()->getContent());
    }

    /**
     * @return KernelBrowser
     */
    private function createAdminClient(): KernelBrowser
    {
        /** @var KernelBrowser $client */
        $client = static::createClient();
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $schemaTool = new \Doctrine\ORM\Tools\SchemaTool($em);
        $schemaTool->createSchema($em->getMetadataFactory()->getAllMetadata());

        $user = (new User())
            ->setFName('Admin')
            ->setLName('User')
            ->setEmail('admin@example.com')
            ->setRoles(['ROLE_ADMINISTRATOR'])
            ->setLastConnection(new \DateTime())
            ->setPassword('test');
        $em->persist($user);
        $em->flush();

        $client->loginUser($user);

        return $client;
    }
}
