<?php

namespace App\Repository;

use App\Entity\Media;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Media>
 */
class MediaRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Media::class);
    }

    public function findOneByEmpreinte(string $empreinte): ?Media
    {
        return $this->findOneBy(['empreinte' => $empreinte]);
    }

    /**
     * @return array{items: Media[], total: int}
     */
    public function findPaginated(?string $type, int $page, int $limit = 24): array
    {
        $page = max(1, $page);

        $qb = $this->createQueryBuilder('m')
            ->orderBy('m.dateAjout', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit);

        if ($type === 'image') {
            $qb->andWhere('m.typeMime LIKE :type')
                ->setParameter('type', 'image/%');
        }

        $paginator = new Paginator($qb);

        return [
            'items' => iterator_to_array($paginator),
            'total' => count($paginator),
        ];
    }
}
