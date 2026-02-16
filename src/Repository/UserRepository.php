<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * Used to upgrade (rehash) the user's password automatically over time.
     */
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    /**
     * Returns membership status counts: ['Active' => n, 'Inactive' => n, 'Transferred' => n]
     */
    public function countByMembershipStatus(): array
    {
        $rows = $this->createQueryBuilder('u')
            ->select('u.membershipStatus AS status, COUNT(u.id) AS total')
            ->groupBy('u.membershipStatus')
            ->getQuery()
            ->getResult();

        $result = ['Active' => 0, 'Inactive' => 0, 'Transferred' => 0];
        foreach ($rows as $row) {
            $key = $row['status'] ?? 'Unknown';
            if (isset($result[$key])) {
                $result[$key] = (int) $row['total'];
            }
        }

        return $result;
    }

    /**
     * Returns age group counts: ['Children' => n, 'Youth' => n, 'Adult' => n]
     */
    public function countByAgeGroup(): array
    {
        $rows = $this->createQueryBuilder('u')
            ->select('u.ageGroup AS ageGroup, COUNT(u.id) AS total')
            ->groupBy('u.ageGroup')
            ->getQuery()
            ->getResult();

        $result = ['Children' => 0, 'Youth' => 0, 'Adult' => 0, 'Unset' => 0];
        foreach ($rows as $row) {
            $key = $row['ageGroup'] ?? 'Unset';
            if (isset($result[$key])) {
                $result[$key] = (int) $row['total'];
            }
        }

        return $result;
    }

    /**
     * Returns the count of members with no church assigned.
     */
    public function countWithoutChurch(): int
    {
        return (int) $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('u.church IS NULL')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Search users by name, email, church, or mission.
     * Excludes the given user (the searcher) and admin users.
     *
     * @return User[]
     */
    public function searchMembers(string $query, User $exclude, int $limit = 20, int $offset = 0): array
    {
        $qb = $this->createQueryBuilder('u')
            ->leftJoin('u.church', 'c')
            ->addSelect('c')
            ->leftJoin('u.mission', 'm')
            ->addSelect('m')
            ->leftJoin('u.district', 'd')
            ->addSelect('d')
            ->where('u.id != :excludeId')
            ->andWhere('u.role != :adminRole')
            ->setParameter('excludeId', $exclude->getId())
            ->setParameter('adminRole', User::ROLE_ADMIN);

        if (!empty($query)) {
            $qb->andWhere(
                $qb->expr()->orX(
                    'LOWER(u.firstName) LIKE :q',
                    'LOWER(u.lastName) LIKE :q',
                    'LOWER(u.email) LIKE :q',
                    'LOWER(c.name) LIKE :q',
                    'LOWER(m.name) LIKE :q',
                    'LOWER(d.name) LIKE :q',
                    "LOWER(CONCAT(u.firstName, ' ', u.lastName)) LIKE :q",
                )
            )->setParameter('q', '%' . mb_strtolower($query) . '%');
        }

        return $qb->orderBy('u.firstName', 'ASC')
            ->addOrderBy('u.lastName', 'ASC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();
    }

    /**
     * Count search results for pagination.
     */
    public function countSearchMembers(string $query, User $exclude): int
    {
        $qb = $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->leftJoin('u.church', 'c')
            ->leftJoin('u.mission', 'm')
            ->leftJoin('u.district', 'd')
            ->where('u.id != :excludeId')
            ->andWhere('u.role != :adminRole')
            ->setParameter('excludeId', $exclude->getId())
            ->setParameter('adminRole', User::ROLE_ADMIN);

        if (!empty($query)) {
            $qb->andWhere(
                $qb->expr()->orX(
                    'LOWER(u.firstName) LIKE :q',
                    'LOWER(u.lastName) LIKE :q',
                    'LOWER(u.email) LIKE :q',
                    'LOWER(c.name) LIKE :q',
                    'LOWER(m.name) LIKE :q',
                    'LOWER(d.name) LIKE :q',
                    "LOWER(CONCAT(u.firstName, ' ', u.lastName)) LIKE :q",
                )
            )->setParameter('q', '%' . mb_strtolower($query) . '%');
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }
}
