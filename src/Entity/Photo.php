<?php

namespace App\Entity;

use App\Repository\PhotoRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\User;
use App\Entity\Dimension;
use App\Entity\Material;

#[ORM\Entity(repositoryClass: PhotoRepository::class)]
class Photo
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'photos')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Type $type = null;

    #[ORM\ManyToOne(inversedBy: 'photos')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Location $location = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $city = null;

    #[ORM\ManyToOne(inversedBy: 'photos')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Colorimetry $colorimetry = null;

    #[ORM\Column(length: 255)]
    private ?string $filePath = null;

    #[ORM\Column(length: 5)]
    private string $watermarkColor = 'white';


    /**
     * @var Collection<int, PhotoTag>
     */
    #[ORM\OneToMany(targetEntity: PhotoTag::class, mappedBy: 'photo')]
    private Collection $photoTags;



    /**
     * @var Collection<int, User>
     */
    #[ORM\ManyToMany(targetEntity: User::class, inversedBy: 'modeledPhotos')]
    private Collection $models;

    /**
     * @var Collection<int, Dimension>
     */
    #[ORM\ManyToMany(targetEntity: Dimension::class, inversedBy: 'photos')]
    private Collection $dimensions;

    /**
     * @var Collection<int, Material>
     */
    #[ORM\ManyToMany(targetEntity: Material::class, inversedBy: 'photos')]
    private Collection $materials;


    #[ORM\Column(options: ['default' => 0])]
    private int $downloadCount = 0;

    #[ORM\Column(options: ['default' => 0])]
    private int $downloadOriginalCount = 0;

    #[ORM\Column(options: ['default' => 0])]
    private int $download1920Count = 0;

    #[ORM\Column(options: ['default' => 0])]
    private int $download1280Count = 0;

    #[ORM\Column(options: ['default' => 0])]
    private int $download640Count = 0;

    #[ORM\Column(options: ['default' => 0])]
    private int $downloadMobileCount = 0;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $uploadDate = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $isDeleted = false;

    public function __construct()
    {
        $this->photoTags = new ArrayCollection();
        $this->models = new ArrayCollection();
        $this->dimensions = new ArrayCollection();
        $this->materials = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getType(): ?Type
    {
        return $this->type;
    }

    public function setType(?Type $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getLocation(): ?Location
    {
        return $this->location;
    }

    public function setLocation(?Location $location): static
    {
        $this->location = $location;

        return $this;
    }

    public function getCity(): ?string
    {
        return $this->city;
    }

    public function setCity(?string $city): static
    {
        $this->city = $city;

        return $this;
    }

    public function getColorimetry(): ?Colorimetry
    {
        return $this->colorimetry;
    }

    public function setColorimetry(?Colorimetry $colorimetry): static
    {
        $this->colorimetry = $colorimetry;

        return $this;
    }

    public function getFilePath(): ?string
    {
        return $this->filePath;
    }

    public function setFilePath(string $filePath): static
    {
        $this->filePath = $filePath;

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
            $photoTag->setPhoto($this);
        }

        return $this;
    }

    public function removePhotoTag(PhotoTag $photoTag): static
    {
        if ($this->photoTags->removeElement($photoTag)) {
            // set the owning side to null (unless already changed)
            if ($photoTag->getPhoto() === $this) {
                $photoTag->setPhoto(null);
            }
        }

        return $this;
    }


    /**
     * @return Collection<int, User>
     */
    public function getModels(): Collection
    {
        return $this->models;
    }

    public function addModel(User $model): static
    {
        if (!$this->models->contains($model)) {
            $this->models->add($model);
            $model->addModeledPhoto($this);
        }

        return $this;
    }

    public function removeModel(User $model): static
    {
        if ($this->models->removeElement($model)) {
            $model->removeModeledPhoto($this);
        }

        return $this;
    }

    public function setModels(Collection $models): static
    {
        $this->models = $models;

        return $this;
    }

    /**
     * @return Collection<int, Dimension>
     */
    public function getDimensions(): Collection
    {
        return $this->dimensions;
    }

    public function addDimension(Dimension $dimension): static
    {
        if (!$this->dimensions->contains($dimension)) {
            $this->dimensions->add($dimension);
            $dimension->addPhoto($this);
        }

        return $this;
    }

    public function removeDimension(Dimension $dimension): static
    {
        if ($this->dimensions->removeElement($dimension)) {
            $dimension->removePhoto($this);
        }

        return $this;
    }

    /**
     * @return Collection<int, Material>
     */
    public function getMaterials(): Collection
    {
        return $this->materials;
    }

    public function addMaterial(Material $material): static
    {
        if (!$this->materials->contains($material)) {
            $this->materials->add($material);
            $material->addPhoto($this);
        }

        return $this;
    }

    public function removeMaterial(Material $material): static
    {
        if ($this->materials->removeElement($material)) {
            $material->removePhoto($this);
        }

        return $this;
    }

    public function getDownloadOriginalCount(): int
    {
        return $this->downloadOriginalCount;
    }

    public function setDownloadOriginalCount(int $count): static
    {
        $this->downloadOriginalCount = $count;

        return $this;
    }

    public function getDownload1920Count(): int
    {
        return $this->download1920Count;
    }

    public function setDownload1920Count(int $count): static
    {
        $this->download1920Count = $count;

        return $this;
    }

    public function getDownload1280Count(): int
    {
        return $this->download1280Count;
    }

    public function setDownload1280Count(int $count): static
    {
        $this->download1280Count = $count;

        return $this;
    }

    public function getDownload640Count(): int
    {
        return $this->download640Count;
    }

    public function setDownload640Count(int $count): static
    {
        $this->download640Count = $count;

        return $this;
    }

    public function getDownloadMobileCount(): int
    {
        return $this->downloadMobileCount;
    }

    public function setDownloadMobileCount(int $count): static
    {
        $this->downloadMobileCount = $count;

        return $this;
    }

    public function getDownloadCount(): int
    {
        return $this->downloadCount;
    }

    public function setDownloadCount(int $downloadCount): static
    {
        $this->downloadCount = $downloadCount;

        return $this;
    }

    public function incrementDownloadCount(string $format = 'original'): static
    {
        ++$this->downloadCount;
        switch ($format) {
            case '1920':
                ++$this->download1920Count;
                break;
            case '1280':
                ++$this->download1280Count;
                break;
            case '640':
                ++$this->download640Count;
                break;
            case 'mobile':
                ++$this->downloadMobileCount;
                break;
            default:
                ++$this->downloadOriginalCount;
                break;
        }

        return $this;
    }

    public function getUploadDate(): ?\DateTimeInterface
    {
        return $this->uploadDate;
    }

    public function setUploadDate(\DateTimeInterface $uploadDate): static
    {
        $this->uploadDate = $uploadDate;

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

    public function getWatermarkColor(): string
    {
        return $this->watermarkColor;
    }

    public function setWatermarkColor(string $watermarkColor): static
    {
        $this->watermarkColor = $watermarkColor;

        return $this;
    }
}
