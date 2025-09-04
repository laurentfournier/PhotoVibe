<?php

namespace App\Repository;

use App\Entity\Photo;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Photo>
 */
class PhotoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Photo::class);
    }

    /**
     * @return Photo[]
     */
    public function findAllActive(): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.isDeleted = :deleted')
            ->setParameter('deleted', false)
            ->getQuery()
            ->getResult();
    }

    public function countActive(): int
    {
        return (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->andWhere('p.isDeleted = :deleted')
            ->setParameter('deleted', false)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function sumDownloads(): int
    {
        return (int) $this->createQueryBuilder('p')
            ->select('COALESCE(SUM(p.downloadCount), 0)')
            ->andWhere('p.isDeleted = :deleted')
            ->setParameter('deleted', false)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function findTopDownloads(int $limit = 100): array
    {
        return $this->createQueryBuilder('p')
            ->select(
                'p.id',
                'p.filePath',
                'p.downloadOriginalCount',
                'p.download1920Count',
                'p.download1280Count',
                'p.download640Count',
                'p.downloadMobileCount',
                'p.downloadCount'
            )
            ->andWhere('p.isDeleted = :deleted')
            ->setParameter('deleted', false)
            ->orderBy('p.downloadCount', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();
    }

    public function findAllForMap(): array
    {
        return $this->createQueryBuilder('p')
            ->select(
                'p.id',
                'p.filePath',
                'p.watermarkColor',
                'p.city',
                'loc.country'
            )
            ->join('p.location', 'loc')
            ->andWhere('p.isDeleted = :deleted')
            ->setParameter('deleted', false)
            ->getQuery()
            ->getArrayResult();
    }

    public function findRandom(int $limit): array
    {
        try {
            $photos = $this->findAll();
        } catch (\Throwable $e) {
            return [];
        }

        $projectDir = dirname(__DIR__, 2);

        $landscapePhotos = array_filter($photos, function (Photo $photo) use ($projectDir) {
            $path = $projectDir . '/' . $photo->getFilePath();
            $size = @getimagesize($path);

            return $size !== false && $size[0] >= $size[1];
        });

        $landscapePhotos = array_values($landscapePhotos);
        shuffle($landscapePhotos);

        return array_slice($landscapePhotos, 0, $limit);
    }

    /**
     * @return Photo[]
     */
    public function findUntagged(): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.photoTags', 'pt')
            ->andWhere('pt.id IS NULL')
            ->andWhere('p.isDeleted = :deleted')
            ->setParameter('deleted', false)
            ->getQuery()
            ->getResult();
    }

//    /**
//     * @return Photo[] Returns an array of Photo objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('p')
//            ->andWhere('p.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('p.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Photo
//    {
//        return $this->createQueryBuilder('p')
//            ->andWhere('p.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
