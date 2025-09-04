<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Tag;
use App\Service\TagTranslationUpdater;
use App\Service\ChatGptClientInterface;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Psr\Container\ContainerInterface;

final class TagTranslationUpdaterTest extends KernelTestCase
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

    public function testUpdatePersistsTranslations(): void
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

        /** @var TagTranslationUpdater $updater */
        $updater = $container->get(TagTranslationUpdater::class);
        $result  = $updater->update();

        $em->refresh($tag);
        $translations = $tag->getTranslations();
        $paramBag = $container->get('parameter_bag');
        $expectedCount = count($paramBag->get('supported_locales')) - 1;
        self::assertCount($expectedCount, $translations);
        $fr = $translations->filter(fn($t) => $t->getLocale() === 'fr')->first();
        self::assertNotFalse($fr);
        self::assertSame('Example Tag fr', $fr->getText());
        self::assertSame([], $result['errors']);
    }
}
