<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Visit;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;

class VisitLogger
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function log(Request $request): void
    {
        $userAgent = $request->headers->get('User-Agent', '');
        $country = strtoupper(substr($request->headers->get('cf-ipcountry', 'XX'), 0, 2));

        $visit = (new Visit())
            ->setVisitedAt(new DateTimeImmutable())
            ->setOs($this->detectOs($userAgent))
            ->setBrowser($this->detectBrowser($userAgent))
            ->setCountry($country);

        $this->entityManager->persist($visit);
        $this->entityManager->flush();
    }

    private function detectOs(string $userAgent): string
    {
        $userAgent = strtolower($userAgent);
        return match (true) {
            str_contains($userAgent, 'windows') => 'Windows',
            str_contains($userAgent, 'mac os') || str_contains($userAgent, 'macintosh') => 'macOS',
            str_contains($userAgent, 'linux') => 'Linux',
            str_contains($userAgent, 'android') => 'Android',
            str_contains($userAgent, 'iphone') || str_contains($userAgent, 'ipad') => 'iOS',
            default => 'Other',
        };
    }

    private function detectBrowser(string $userAgent): string
    {
        $userAgent = strtolower($userAgent);
        return match (true) {
            str_contains($userAgent, 'chrome') && !str_contains($userAgent, 'edg') => 'Chrome',
            str_contains($userAgent, 'firefox') => 'Firefox',
            str_contains($userAgent, 'safari') && !str_contains($userAgent, 'chrome') => 'Safari',
            str_contains($userAgent, 'edg') => 'Edge',
            default => 'Other',
        };
    }
}
