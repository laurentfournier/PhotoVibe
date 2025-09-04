<?php
declare(strict_types=1);

namespace App\Controller;

use App\Entity\Photo;
use App\Repository\ColorimetryRepository;
use App\Repository\LocationRepository;
use App\Repository\PhotoRepository;
use App\Repository\TypeRepository;
use App\Repository\UserRepository;
use App\Repository\WatermarkRepository;
use App\Service\TagNormalizer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class GalleryController extends AbstractController
{
    /**
     * Display the gallery gallery with optional filters.
     *
     * @return Response
     */
    #[Route('/gallery', name: 'app_gallery')]
    public function index(
        Request $request,
        PhotoRepository $photoRepository,
        TypeRepository $typeRepository,
        LocationRepository $locationRepository,
        ColorimetryRepository $colorimetryRepository,
        UserRepository $userRepository,
        WatermarkRepository $watermarkRepository,
        TagNormalizer $tagNormalizer
    ): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');

        $qb = $photoRepository->createQueryBuilder('p')
            ->select('p.id', 'p.filePath', 'p.watermarkColor', 'p.uploadDate')
            ->distinct()
            ->leftJoin('p.photoTags', 'pt')
            ->leftJoin('pt.tag', 't')
            ->leftJoin('t.translations', 'tt')
            ->leftJoin('p.models', 'm')
            ->andWhere('p.isDeleted = :deleted')
            ->setParameter('deleted', false);

        $typeId = $request->query->all('type');
        if (!empty($typeId)) {
            $qb->andWhere('p.type IN (:type)')->setParameter('type', $typeId);
        }

        $locationId = $request->query->all('location');
        if (!empty($locationId)) {
            $qb->andWhere('p.location IN (:location)')->setParameter('location', $locationId);
        }

        $colorimetryId = $request->query->all('colorimetry');
        if (!empty($colorimetryId)) {
            $qb->andWhere('p.colorimetry IN (:colorimetry)')->setParameter('colorimetry', $colorimetryId);
        }

        $tagInput = $request->query->get('tag');
        if (!empty($tagInput)) {
            $rawTags = array_filter(array_map('trim', preg_split('/[\s,]+/', $tagInput)));
            if (!empty($rawTags)) {
                $normalizedTags = array_map(static fn(string $t) => $tagNormalizer->normalize($t), $rawTags);
                $tagConditions = [];
                foreach ($normalizedTags as $idx => $tag) {
                    $exactParam = 'tagExact' . $idx;
                    $likeParam = 'tagLike' . $idx;
                    $tagConditions[] = $qb->expr()->orX(
                        $qb->expr()->eq('t.canonicalKey', ':' . $exactParam),
                        $qb->expr()->eq('tt.slug', ':' . $exactParam),
                        $qb->expr()->like('t.canonicalKey', ':' . $likeParam),
                        $qb->expr()->like('tt.slug', ':' . $likeParam)
                    );
                    $qb->setParameter($exactParam, $tag);
                    $qb->setParameter($likeParam, $tag . '-%');
                }

                if ($tagConditions !== []) {
                    $qb->andWhere($qb->expr()->orX(...$tagConditions));
                }
            }
        }

        $modelId = $request->query->all('model');
        if (!empty($modelId)) {
            $qb->andWhere('m.id IN (:model)')->setParameter('model', $modelId);
        }

        $qb->orderBy('p.uploadDate', 'DESC')
            ->setMaxResults(100);

        $photos = $qb->getQuery()->getArrayResult();

        $watermark = $watermarkRepository->find(1);

        $response = $this->render('gallery/index.html.twig', [
            'photos' => $photos,
            'types' => $typeRepository->findAll(),
            'locations' => $locationRepository->findAll(),
            'colorimetries' => $colorimetryRepository->findAll(),
            'models' => $userRepository->createQueryBuilder('u')
                ->where('u.roles LIKE :role')
                ->setParameter('role', '%ROLE_MODEL%')
                ->getQuery()
                ->getResult(),
            'selected' => [
                'type' => $typeId,
                'location' => $locationId,
                'colorimetry' => $colorimetryId,
                'tag' => $tagInput,
                'model' => $modelId,
            ],
            'watermark' => $watermark,
            'controllerName' => 'galleryController',
            'controllerPath' => substr(__FILE__, strlen($projectDir) + 1),
            'templatePath' => 'templates/gallery/index.html.twig',
        ]);

        return $response;
    }

    /**
     * Increment the download count for a photo and return the new value.
     *
     * @return JsonResponse
     */
    #[Route('/gallery/{id}/download', name: 'app_gallery_download', methods: ['POST'])]
    public function download(Photo $photo, Request $request, EntityManagerInterface $entityManager): JsonResponse
    {
        $format = $request->request->get('format', 'original');
        $photo->incrementDownloadCount($format);
        $entityManager->flush();

        return $this->json(['downloadCount' => $photo->getDownloadCount()]);
    }
}
