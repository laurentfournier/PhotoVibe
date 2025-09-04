<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Visit;
use App\Service\VisitLogger;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;

final class VisitLoggerTest extends KernelTestCase
{
    public function testLogStoresTwoLetterCountryCode(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        /** @var EntityManagerInterface $em */
        $em = $container->get(EntityManagerInterface::class);
        $schemaTool = new SchemaTool($em);
        $metadata = $em->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        /** @var VisitLogger $logger */
        $logger = $container->get(VisitLogger::class);
        $request = Request::create('/', 'GET', [], [], [], ['HTTP_USER_AGENT' => '']);
        $logger->log($request);

        $visit = $em->getRepository(Visit::class)->findOneBy([]);
        self::assertInstanceOf(Visit::class, $visit);
        self::assertSame('XX', $visit->getCountry());
    }
}
