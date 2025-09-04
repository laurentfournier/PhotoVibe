<?php

namespace App\Entity;

use App\Repository\WatermarkRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: WatermarkRepository::class)]
class Watermark
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $whitePath = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $blackPath = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getWhitePath(): ?string
    {
        return $this->whitePath;
    }

    public function setWhitePath(?string $whitePath): static
    {
        $this->whitePath = $whitePath;

        return $this;
    }

    public function getBlackPath(): ?string
    {
        return $this->blackPath;
    }

    public function setBlackPath(?string $blackPath): static
    {
        $this->blackPath = $blackPath;

        return $this;
    }
}
