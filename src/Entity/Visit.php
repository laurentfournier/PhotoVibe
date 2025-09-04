<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\VisitRepository;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: VisitRepository::class)]
class Visit
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private DateTimeImmutable $visitedAt;

    #[ORM\Column(length: 50)]
    private string $os;

    #[ORM\Column(length: 50)]
    private string $browser;

    #[ORM\Column(length: 2)]
    private string $country;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getVisitedAt(): DateTimeImmutable
    {
        return $this->visitedAt;
    }

    public function setVisitedAt(DateTimeImmutable $visitedAt): self
    {
        $this->visitedAt = $visitedAt;
        return $this;
    }

    public function getOs(): string
    {
        return $this->os;
    }

    public function setOs(string $os): self
    {
        $this->os = $os;
        return $this;
    }

    public function getBrowser(): string
    {
        return $this->browser;
    }

    public function setBrowser(string $browser): self
    {
        $this->browser = $browser;
        return $this;
    }

    public function getCountry(): string
    {
        return $this->country;
    }

    public function setCountry(string $country): self
    {
        $this->country = $country;
        return $this;
    }
}
