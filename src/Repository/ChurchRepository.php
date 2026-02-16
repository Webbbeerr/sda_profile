<?php

namespace App\Repository;

use App\Entity\Church;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Church>
 */
class ChurchRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Church::class);
    }

    /**
     * Returns top churches by member count (descending).
     *
     * @return Church[]
     */
    public function findTopByMemberCount(int $limit = 5): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.members', 'm')
            ->addSelect('COUNT(m.id) AS HIDDEN memberCount')
            ->groupBy('c.id')
            ->orderBy('memberCount', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
