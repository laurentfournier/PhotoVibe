<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Colorimetry;
use App\Entity\Location;
use App\Entity\Photo;
use App\Entity\Type;
use App\Service\ImageTagger;
use App\Service\TagManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

class PhotoController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    #[Route('/upload', name: 'photo_upload', methods: ['POST'])]
    public function upload(Request $request, ImageTagger $tagger, TagManager $tagManager, SluggerInterface $slugger): JsonResponse
    {
        /** @var UploadedFile|null $file */
        $file = $request->files->get('image');
        if (!$file instanceof UploadedFile || !$file->isValid()) {
            return $this->json(['error' => 'Invalid file'], 400);
        }

        if (!in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return $this->json(['error' => 'Unsupported file type'], 400);
        }
        if ($file->getSize() > 10 * 1024 * 1024) {
            return $this->json(['error' => 'File too large'], 400);
        }

        $original = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeName = $slugger->slug($original)->lower()->toString();
        $newName = $safeName . '-' . uniqid() . '.' . $file->guessExtension();
        $uploadDir = $this->getParameter('kernel.project_dir') . '/public/uploads';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        $file->move($uploadDir, $newName);
        $relativePath = '/uploads/' . $newName;

        $type = (new Type())->setName('default');
        $location = (new Location())->setCountry('unknown');
        $color = (new Colorimetry())->setType('unknown');
        $this->em->persist($type);
        $this->em->persist($location);
        $this->em->persist($color);
        $photo = (new Photo())
            ->setType($type)
            ->setLocation($location)
            ->setColorimetry($color)
            ->setFilePath($relativePath)
            ->setUploadDate(new \DateTime());
        $this->em->persist($photo);
        $this->em->flush();

        $lang = $request->request->get('lang', $this->getParameter('tags_default_lang'));
        $tags = $tagger->analyze($uploadDir . '/' . $newName, $lang);

        [$created, $linked] = $tagManager->addTags($photo->getId(), $tags);

        return $this->json([
            'photo_id' => $photo->getId(),
            'path' => $relativePath,
            'tags' => $tags,
            'count_created' => $created,
            'count_linked' => $linked,
        ]);
    }
}
