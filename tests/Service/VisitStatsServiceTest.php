<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Visit;
use App\Service\VisitStatsService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class VisitStatsServiceTest extends KernelTestCase
{
    public function testGetStatsReturnsCounts(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        /** @var EntityManagerInterface $em */
        $em = $container->get(EntityManagerInterface::class);
        $schemaTool = new SchemaTool($em);
        $metadata = $em->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        $visit1 = (new Visit())
            ->setVisitedAt(new \DateTimeImmutable('2025-01-01'))
            ->setOs('Windows')
            ->setBrowser('Chrome')
            ->setCountry('US');
        $visit2 = (new Visit())
            ->setVisitedAt(new \DateTimeImmutable('2025-01-02'))
            ->setOs('Linux')
            ->setBrowser('Firefox')
            ->setCountry('FR');
        $em->persist($visit1);
        $em->persist($visit2);
        $em->flush();

        /** @var VisitStatsService $service */
        $service = $container->get(VisitStatsService::class);
        $stats = $service->getStats('all_time', null, 'en');

        self::assertSame(2, $stats['total']);
        ksort($stats['perOs']);
        ksort($stats['perBrowser']);
        ksort($stats['perCountry']);
        self::assertSame(['Linux' => 1, 'Windows' => 1], $stats['perOs']);
        self::assertSame(['Chrome' => 1, 'Firefox' => 1], $stats['perBrowser']);
        self::assertSame(['France' => 1, 'United States' => 1], $stats['perCountry']);
    }

    public function testGetStatsFiltersCurrentMonth(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        /** @var EntityManagerInterface $em */
        $em = $container->get(EntityManagerInterface::class);
        $schemaTool = new SchemaTool($em);
        $metadata = $em->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        $current = new \DateTimeImmutable('first day of this month');
        $visitThisMonth = (new Visit())
            ->setVisitedAt($current)
            ->setOs('Windows')
            ->setBrowser('Chrome')
            ->setCountry('US');
        $visitLastMonth = (new Visit())
            ->setVisitedAt($current->modify('-1 month'))
            ->setOs('Linux')
            ->setBrowser('Firefox')
            ->setCountry('FR');
        $em->persist($visitThisMonth);
        $em->persist($visitLastMonth);
        $em->flush();

        /** @var VisitStatsService $service */
        $service = $container->get(VisitStatsService::class);
        $stats = $service->getStats('this_month', null, 'en');

        self::assertSame(1, $stats['total']);
        self::assertSame(['Windows' => 1], $stats['perOs']);
        self::assertSame(['Chrome' => 1], $stats['perBrowser']);
        self::assertSame(['United States' => 1], $stats['perCountry']);
    }

    public function testGetStatsLabelsUnknownCountry(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        /** @var EntityManagerInterface $em */
        $em = $container->get(EntityManagerInterface::class);
        $schemaTool = new SchemaTool($em);
        $metadata = $em->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        $visit = (new Visit())
            ->setVisitedAt(new \DateTimeImmutable('2025-01-01'))
            ->setOs('Other')
            ->setBrowser('Other')
            ->setCountry('XX');
        $em->persist($visit);
        $em->flush();

        /** @var VisitStatsService $service */
        $service = $container->get(VisitStatsService::class);
        $stats = $service->getStats('all_time', null, 'en');

        self::assertSame(['admin.unknown_country' => 1], $stats['perCountry']);
    }
}
