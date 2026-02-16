<?php

namespace App\Repository;

use App\Entity\Announcement;
use App\Entity\Mission;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Announcement>
 */
class AnnouncementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Announcement::class);
    }

    /**
     * Find announcements visible to a user based on their mission.
     * Returns public announcements + announcements for the user's mission.
     * Pinned first, then by creation date descending.
     */
    public function findVisibleToMission(?Mission $mission): array
    {
        $qb = $this->createQueryBuilder('a')
            ->leftJoin('a.author', 'u')
            ->addSelect('u')
            ->leftJoin('a.mission', 'm')
            ->addSelect('m');

        if ($mission !== null) {
            $qb->where('a.mission IS NULL OR a.mission = :mission')
               ->setParameter('mission', $mission);
        } else {
            // User has no mission — only show public announcements
            $qb->where('a.mission IS NULL');
        }

        $qb->orderBy('a.isPinned', 'DESC')
           ->addOrderBy('a.createdAt', 'DESC');

        return $qb->getQuery()->getResult();
    }

    /**
     * Find announcements for a specific mission only (not public).
     */
    public function findByMission(Mission $mission): array
    {
        return $this->createQueryBuilder('a')
            ->leftJoin('a.author', 'u')
            ->addSelect('u')
            ->where('a.mission = :mission')
            ->setParameter('mission', $mission)
            ->orderBy('a.isPinned', 'DESC')
            ->addOrderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find public (general) announcements only.
     */
    public function findPublic(): array
    {
        return $this->createQueryBuilder('a')
            ->leftJoin('a.author', 'u')
            ->addSelect('u')
            ->where('a.mission IS NULL')
            ->orderBy('a.isPinned', 'DESC')
            ->addOrderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Count announcements per mission (for the index cards).
     */
    public function countByMission(): array
    {
        return $this->createQueryBuilder('a')
            ->select('IDENTITY(a.mission) AS missionId, COUNT(a.id) AS total')
            ->where('a.mission IS NOT NULL')
            ->groupBy('a.mission')
            ->getQuery()
            ->getResult();
    }

    /**
     * Count public announcements.
     */
    public function countPublic(): int
    {
        return (int) $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->where('a.mission IS NULL')
            ->getQuery()
            ->getSingleScalarResult();
    }
}
