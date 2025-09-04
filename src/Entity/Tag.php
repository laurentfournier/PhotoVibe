<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\TagRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TagRepository::class)]
class Tag
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80, unique: true)]
    private ?string $canonicalKey = null;

    #[ORM\Column(length: 80)]
    private ?string $sourceText = null;

    #[ORM\Column(length: 10)]
    private ?string $sourceLocale = null;

    #[ORM\Column(length: 80, unique: false)]
    private ?string $word = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $isDeleted = false;

    /**
     * @var Collection<int, PhotoTag>
     */
    #[ORM\OneToMany(targetEntity: PhotoTag::class, mappedBy: 'tag')]
    private Collection $photoTags;

    /**
     * @var Collection<int, TagTranslation>
     */
    #[ORM\OneToMany(mappedBy: 'tag', targetEntity: TagTranslation::class, orphanRemoval: true)]
    private Collection $translations;

    public function __construct()
    {
        $this->photoTags = new ArrayCollection();
        $this->translations = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCanonicalKey(): ?string
    {
        return $this->canonicalKey;
    }

    public function setCanonicalKey(string $canonicalKey): static
    {
        $this->canonicalKey = $canonicalKey;

        return $this;
    }

    public function getSourceText(): ?string
    {
        return $this->sourceText;
    }

    public function setSourceText(string $sourceText): static
    {
        $this->sourceText = $sourceText;

        return $this;
    }

    public function getSourceLocale(): ?string
    {
        return $this->sourceLocale;
    }

    public function setSourceLocale(string $sourceLocale): static
    {
        $this->sourceLocale = $sourceLocale;

        return $this;
    }

    public function getWord(): ?string
    {
        return $this->word;
    }

    public function setWord(string $word): static
    {
        $this->word = $word;

        return $this;
    }

    public function isDeleted(): bool
    {
        return $this->isDeleted;
    }

    public function setIsDeleted(bool $isDeleted): static
    {
        $this->isDeleted = $isDeleted;

        return $this;
    }

    /**
     * @return Collection<int, PhotoTag>
     */
    public function getPhotoTags(): Collection
    {
        return $this->photoTags;
    }

    public function addPhotoTag(PhotoTag $photoTag): static
    {
        if (!$this->photoTags->contains($photoTag)) {
            $this->photoTags->add($photoTag);
            $photoTag->setTag($this);
        }

        return $this;
    }

    public function removePhotoTag(PhotoTag $photoTag): static
    {
        if ($this->photoTags->removeElement($photoTag)) {
            // set the owning side to null (unless already changed)
            if ($photoTag->getTag() === $this) {
                $photoTag->setTag(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, TagTranslation>
     */
    public function getTranslations(): Collection
    {
        return $this->translations;
    }

    public function addTranslation(TagTranslation $translation): static
    {
        if (!$this->translations->contains($translation)) {
            $this->translations->add($translation);
            $translation->setTag($this);
        }

        return $this;
    }

    public function removeTranslation(TagTranslation $translation): static
    {
        if ($this->translations->removeElement($translation)) {
            if ($translation->getTag() === $this) {
                $translation->setTag(null);
            }
        }

        return $this;
    }
}
