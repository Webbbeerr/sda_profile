<?php

namespace App\Repository;

use App\Entity\Friendship;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Friendship>
 */
class FriendshipRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Friendship::class);
    }

    /**
     * Find the friendship record between two users (in either direction).
     */
    public function findBetween(User $a, User $b): ?Friendship
    {
        return $this->createQueryBuilder('f')
            ->where('(f.requester = :a AND f.addressee = :b) OR (f.requester = :b AND f.addressee = :a)')
            ->setParameter('a', $a)
            ->setParameter('b', $b)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Find all accepted friends for a user.
     *
     * @return Friendship[]
     */
    public function findFriendsOf(User $user): array
    {
        return $this->createQueryBuilder('f')
            ->leftJoin('f.requester', 'r')->addSelect('r')
            ->leftJoin('f.addressee', 'a')->addSelect('a')
            ->where('(f.requester = :user OR f.addressee = :user)')
            ->andWhere('f.status = :status')
            ->setParameter('user', $user)
            ->setParameter('status', Friendship::STATUS_ACCEPTED)
            ->orderBy('f.updatedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find pending friend requests received by a user.
     *
     * @return Friendship[]
     */
    public function findPendingReceivedFor(User $user): array
    {
        return $this->createQueryBuilder('f')
            ->leftJoin('f.requester', 'r')->addSelect('r')
            ->where('f.addressee = :user')
            ->andWhere('f.status = :status')
            ->setParameter('user', $user)
            ->setParameter('status', Friendship::STATUS_PENDING)
            ->orderBy('f.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find pending friend requests sent by a user.
     *
     * @return Friendship[]
     */
    public function findPendingSentBy(User $user): array
    {
        return $this->createQueryBuilder('f')
            ->leftJoin('f.addressee', 'a')->addSelect('a')
            ->where('f.requester = :user')
            ->andWhere('f.status = :status')
            ->setParameter('user', $user)
            ->setParameter('status', Friendship::STATUS_PENDING)
            ->orderBy('f.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Count pending friend requests received by a user.
     */
    public function countPendingFor(User $user): int
    {
        return (int) $this->createQueryBuilder('f')
            ->select('COUNT(f.id)')
            ->where('f.addressee = :user')
            ->andWhere('f.status = :status')
            ->setParameter('user', $user)
            ->setParameter('status', Friendship::STATUS_PENDING)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Get a map of friendship statuses between the current user and a list of users.
     * Returns [userId => ['status' => ..., 'friendshipId' => ..., 'direction' => 'sent'|'received']]
     *
     * @param User[] $users
     * @return array<int, array{status: string, friendshipId: int, direction: string}>
     */
    public function getFriendshipStatusMap(User $currentUser, array $users): array
    {
        if (empty($users)) {
            return [];
        }

        $userIds = array_map(fn(User $u) => $u->getId(), $users);

        $friendships = $this->createQueryBuilder('f')
            ->where(
                '(f.requester = :me AND f.addressee IN (:ids)) OR (f.addressee = :me AND f.requester IN (:ids))'
            )
            ->setParameter('me', $currentUser)
            ->setParameter('ids', $userIds)
            ->getQuery()
            ->getResult();

        $map = [];
        /** @var Friendship $f */
        foreach ($friendships as $f) {
            if ($f->getRequester()->getId() === $currentUser->getId()) {
                $otherId = $f->getAddressee()->getId();
                $direction = 'sent';
            } else {
                $otherId = $f->getRequester()->getId();
                $direction = 'received';
            }
            $map[$otherId] = [
                'status'       => $f->getStatus(),
                'friendshipId' => $f->getId(),
                'direction'    => $direction,
            ];
        }

        return $map;
    }

    /**
     * Count accepted friends for a user.
     */
    public function countFriendsOf(User $user): int
    {
        return (int) $this->createQueryBuilder('f')
            ->select('COUNT(f.id)')
            ->where('(f.requester = :user OR f.addressee = :user)')
            ->andWhere('f.status = :status')
            ->setParameter('user', $user)
            ->setParameter('status', Friendship::STATUS_ACCEPTED)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
