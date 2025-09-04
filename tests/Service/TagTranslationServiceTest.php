<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Tag;
use App\Service\TagTranslationService;
use App\Service\ChatGptClientInterface;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Psr\Container\ContainerInterface;

final class TagTranslationServiceTest extends KernelTestCase
{
    private function stubTranslator(ContainerInterface $container): void
    {
        $container->set(ChatGptClientInterface::class, new class implements ChatGptClientInterface {
            public function respond(array $contentItems, array $options = []): string
            {
                return '';
            }

            public function translate(string $text, string $sourceLocale, string $targetLocale): string
            {
                return $text.' '.$targetLocale;
            }
        });
    }

    public function testTranslateGeneratesSlug(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        $this->stubTranslator($container);
        /** @var EntityManagerInterface $em */
        $em = $container->get(EntityManagerInterface::class);
        $schemaTool = new SchemaTool($em);
        $metadata = $em->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        $tag = (new Tag())
            ->setCanonicalKey('example')
            ->setSourceText('Example Tag')
            ->setSourceLocale('en')
            ->setWord('example');
        $em->persist($tag);
        $em->flush();

        /** @var TagTranslationService $service */
        $service = $container->get(TagTranslationService::class);
        $service->translate($tag, ['fr']);
        $em->refresh($tag);

        $translation = $tag->getTranslations()->first();
        self::assertNotFalse($translation);
        self::assertSame('fr', $translation->getLocale());
        self::assertSame('Example Tag fr', $translation->getText());
        self::assertSame('example-tag-fr', $translation->getSlug());
    }

    public function testTranslateFallsBackToWordWhenSourceTextMissing(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        $this->stubTranslator($container);
        /** @var EntityManagerInterface $em */
        $em = $container->get(EntityManagerInterface::class);
        $schemaTool = new SchemaTool($em);
        $metadata = $em->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        $tag = (new Tag())
            ->setCanonicalKey('fallback')
            ->setSourceLocale('en')
            ->setSourceText('')
            ->setWord('Fallback Word');
        $em->persist($tag);
        $em->flush();

        /** @var TagTranslationService $service */
        $service = $container->get(TagTranslationService::class);
        $service->translate($tag, ['fr']);
        $em->refresh($tag);

        $translation = $tag->getTranslations()->first();
        self::assertNotFalse($translation);
        self::assertSame('Fallback Word fr', $translation->getText());
        self::assertSame('fallback-word-fr', $translation->getSlug());
    }
}
