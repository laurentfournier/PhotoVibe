<?php
namespace App\Tests;

use App\Entity\Photo;
use App\Entity\Type;
use App\Entity\Location;
use App\Entity\Colorimetry;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Doctrine\ORM\EntityManagerInterface;

class PhotoDownloadCounterTest extends WebTestCase
{
    private EntityManagerInterface $entityManager;
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get('doctrine')->getManager();

        $schemaTool = new SchemaTool($this->entityManager);
        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropDatabase();
        if (!empty($metadata)) {
            $schemaTool->createSchema($metadata);
        }
    }

    public function testDownloadCounterIncrements(): void
    {
        $type = (new Type())->setName('test');
        $location = (new Location())->setCountry('test');
        $colorimetry = (new Colorimetry())->setType('test');

        $photo = (new Photo())
            ->setType($type)
            ->setLocation($location)
            ->setColorimetry($colorimetry)
            ->setFilePath('file.jpg')
            ->setUploadDate(new \DateTime());

        $this->entityManager->persist($type);
        $this->entityManager->persist($location);
        $this->entityManager->persist($colorimetry);
        $this->entityManager->persist($photo);
        $this->entityManager->flush();

        $this->client->request('POST', '/photos/' . $photo->getId() . '/download');

        $this->assertResponseIsSuccessful();
        $this->entityManager->refresh($photo);
        $this->assertSame(1, $photo->getDownloadCount());
    }
}
