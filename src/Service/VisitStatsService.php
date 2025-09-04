<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\VisitRepository;
use DateTimeImmutable;
use Symfony\Component\Intl\Countries;

/**
 * Provides visit statistics.
 */
class VisitStatsService
{
    public function __construct(private VisitRepository $visitRepository)
    {
    }

    /**
     * Returns visit statistics for a given period.
     *
     * @param string      $period Time range identifier (e.g. this_month, last_month, all_time)
     * @param string|null $date   Optional date in YYYY-MM format
     * @param string|null $locale Optional locale used for country names
     *
     * @return array{
     *   total: int,
     *   perOs: array<string,int>,
     *   perBrowser: array<string,int>,
     *   perCountry: array<string,int>
     * }
     */
    public function getStats(string $period, ?string $date = null, ?string $locale = null): array
    {
        [$start, $end] = $this->resolvePeriod($period, $date);

        $qb = $this->visitRepository->createQueryBuilder('v')
            ->andWhere('v.visitedAt >= :start')
            ->andWhere('v.visitedAt < :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end);

        $total = (int) (clone $qb)
            ->select('COUNT(v.id)')
            ->getQuery()
            ->getSingleScalarResult();

        $perOs = $this->groupCount(clone $qb, 'v.os');
        $perBrowser = $this->groupCount(clone $qb, 'v.browser');
        $perCountryCodes = $this->groupCount(clone $qb, 'v.country');

        $perCountry = [];
        foreach ($perCountryCodes as $code => $count) {
            $name = match (true) {
                Countries::exists($code) => Countries::getName($code, $locale),
                $code === 'XX' => 'admin.unknown_country',
                default => $code,
            };
            $perCountry[$name] = $count;
        }

        return [
            'total' => $total,
            'perOs' => $perOs,
            'perBrowser' => $perBrowser,
            'perCountry' => $perCountry,
        ];
    }

    /**
     * @return array{0: DateTimeImmutable, 1: DateTimeImmutable}
     */
    private function resolvePeriod(string $period, ?string $date): array
    {
        if ($period === 'this_month') {
            $start = new DateTimeImmutable('first day of this month');
            $start = $start->setTime(0, 0);
            $end = $start->modify('first day of next month');
        } elseif ($period === 'last_month') {
            if ($date !== null) {
                $start = DateTimeImmutable::createFromFormat('Y-m', $date) ?: new DateTimeImmutable('first day of last month');
            } else {
                $start = new DateTimeImmutable('first day of last month');
            }
            $start = $start->setTime(0, 0);
            $end = $start->modify('first day of next month');
        } else {
            $start = new DateTimeImmutable('1970-01-01');
            $end = new DateTimeImmutable('tomorrow');
        }

        return [$start, $end];
    }

    /**
     * @param \Doctrine\ORM\QueryBuilder $qb
     * @param string                       $field
     *
     * @return array<string,int>
     */
    private function groupCount($qb, string $field): array
    {
        $rows = $qb->select($field . ' AS name, COUNT(v.id) AS cnt')
            ->groupBy($field)
            ->getQuery()
            ->getArrayResult();

        $result = [];
        foreach ($rows as $row) {
            $result[$row['name']] = (int) $row['cnt'];
        }

        return $result;
    }
}
