<?php
declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Colorimetry;
use App\Entity\Location;
use App\Entity\Photo;
use App\Entity\PhotoTag;
use App\Entity\Tag;
use App\Entity\TagTranslation;
use App\Entity\Type;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class PhotosControllerTest extends WebTestCase
{
    public function testGalleryDisplaysEachPhotoOnce(): void
    {
        [$client] = $this->createClientWithTaggedPhoto();

        $crawler = $client->request('GET', '/photos');

        self::assertResponseIsSuccessful();
        self::assertSame(1, $crawler->filter('.gallery-image-wrapper')->count());
    }

    public function testGallerySearchMatchesTagTranslations(): void
    {
        [$client] = $this->createClientWithTaggedPhoto();

        $crawler = $client->request('GET', '/photos?tag=' . rawurlencode('"BÁR"'));

        self::assertResponseIsSuccessful();
        self::assertSame(1, $crawler->filter('.gallery-image-wrapper')->count());
    }

    public function testGallerySearchMatchesNumberedSlug(): void
    {
        [$client] = $this->createClientWithTaggedPhoto();

        $crawler = $client->request('GET', '/photos?tag=' . rawurlencode('bar-2'));

        self::assertResponseIsSuccessful();
        self::assertSame(1, $crawler->filter('.gallery-image-wrapper')->count());
    }

    /**
     * @return array{0: KernelBrowser}
     */
    private function createClientWithTaggedPhoto(): array
    {
        /** @var KernelBrowser $client */
        $client = static::createClient();
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $schemaTool = new \Doctrine\ORM\Tools\SchemaTool($em);
        $schemaTool->createSchema($em->getMetadataFactory()->getAllMetadata());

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
            ->setFilePath('dummy.jpg')
            ->setUploadDate(new \DateTime());
        $em->persist($photo);

        $tag1 = (new Tag())
            ->setCanonicalKey('tag1')
            ->setSourceText('tag1')
            ->setSourceLocale('en')
            ->setWord('tag1');
        $tag2 = (new Tag())
            ->setCanonicalKey('tag2')
            ->setSourceText('tag2')
            ->setSourceLocale('en')
            ->setWord('tag2');
        $em->persist($tag1);
        $em->persist($tag2);

        $translation = (new TagTranslation())
            ->setTag($tag1)
            ->setLocale('fr')
            ->setText('"Bár"')
            ->setSlug('bar-1');
        $em->persist($translation);

        $photoTag1 = (new PhotoTag())->setPhoto($photo)->setTag($tag1);
        $photoTag2 = (new PhotoTag())->setPhoto($photo)->setTag($tag2);
        $em->persist($photoTag1);
        $em->persist($photoTag2);

        $em->flush();

        return [$client];
    }
}

