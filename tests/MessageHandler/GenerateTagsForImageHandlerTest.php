<?php

namespace App\Tests\MessageHandler;

use App\Entity\Colorimetry;
use App\Entity\Location;
use App\Entity\Photo;
use App\Entity\Tag;
use App\Entity\Type;
use App\Message\GenerateTagsForImage;
use App\MessageHandler\GenerateTagsForImageHandler;
use App\Repository\PhotoRepository;
use App\Service\ImageTagService;
use App\Service\TagManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class GenerateTagsForImageHandlerTest extends KernelTestCase
{
    public function testStoresAndLinksTags(): void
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

        $photo = (new Photo())
            ->setType($type)
            ->setLocation($location)
            ->setColorimetry($color)
            ->setFilePath('dummy.jpg')
            ->setUploadDate(new \DateTime());
        $em->persist($photo);

        $existingTag = (new Tag())
            ->setCanonicalKey('tag1')
            ->setSourceText('tag1')
            ->setSourceLocale('en')
            ->setWord('tag1');
        $em->persist($existingTag);
        $em->flush();

        $tagService = new class extends ImageTagService {
            public function __construct() {}
            public function generateTagsFromImage(string $imagePath, int $maxTags = 12): array
            {
                return ['tag1', 'tag2'];
            }
        };

        /** @var PhotoRepository $photoRepo */
        $photoRepo = $container->get(PhotoRepository::class);
        /** @var TagManager $tagManager */
        $tagManager = $container->get(TagManager::class);
        $handler = new GenerateTagsForImageHandler(
            $tagService,
            $photoRepo,
            $tagManager,
            $container->getParameter('kernel.project_dir')
        );

        $handler(new GenerateTagsForImage('dummy.jpg'));

        $em->clear();
        $reloaded = $em->getRepository(Photo::class)->find($photo->getId());
        self::assertCount(2, $reloaded->getPhotoTags());

        $words = [];
        foreach ($reloaded->getPhotoTags() as $photoTag) {
            $words[] = $photoTag->getTag()->getWord();
        }
        sort($words);
        self::assertSame(['tag1', 'tag2'], $words);

        self::assertSame($existingTag->getId(), $em->getRepository(Tag::class)->findOneBy(['word' => 'tag1'])->getId());
    }
}

