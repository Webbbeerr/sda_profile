<?php

namespace App\Repository;

use App\Entity\Message;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Message>
 */
class MessageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Message::class);
    }

    /**
     * Get messages between two users, ordered newest-first (for loading).
     *
     * @return Message[]
     */
    public function findConversation(User $a, User $b, int $limit = 50, int $offset = 0): array
    {
        return $this->createQueryBuilder('m')
            ->where('(m.sender = :a AND m.receiver = :b) OR (m.sender = :b AND m.receiver = :a)')
            ->setParameter('a', $a)
            ->setParameter('b', $b)
            ->orderBy('m.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();
    }

    /**
     * Get new messages in a conversation after a given timestamp (for polling).
     *
     * @return Message[]
     */
    public function findNewMessages(User $a, User $b, \DateTimeInterface $after): array
    {
        return $this->createQueryBuilder('m')
            ->where('(m.sender = :a AND m.receiver = :b) OR (m.sender = :b AND m.receiver = :a)')
            ->andWhere('m.createdAt > :after')
            ->setParameter('a', $a)
            ->setParameter('b', $b)
            ->setParameter('after', $after)
            ->orderBy('m.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Get the list of conversations for a user — returns the latest message
     * per unique conversation partner, ordered by most recent.
     *
     * @return array<array{partner: User, lastMessage: Message, unreadCount: int}>
     */
    public function findConversations(User $user): array
    {
        $conn = $this->getEntityManager()->getConnection();

        // Get the latest message id for each unique conversation partner
        $sql = '
            SELECT partner_id, MAX(id) AS last_message_id
            FROM (
                SELECT receiver_id AS partner_id, id FROM message WHERE sender_id = :uid
                UNION ALL
                SELECT sender_id AS partner_id, id FROM message WHERE receiver_id = :uid
            ) AS conversations
            GROUP BY partner_id
            ORDER BY last_message_id DESC
        ';

        $rows = $conn->executeQuery($sql, ['uid' => $user->getId()])->fetchAllAssociative();

        if (empty($rows)) {
            return [];
        }

        $em = $this->getEntityManager();
        $userRepo = $em->getRepository(User::class);
        $conversations = [];

        foreach ($rows as $row) {
            $partner = $userRepo->find($row['partner_id']);
            if (!$partner) {
                continue;
            }

            $lastMessage = $this->find($row['last_message_id']);
            if (!$lastMessage) {
                continue;
            }

            $unreadCount = $this->countUnreadFromUser($partner, $user);

            $conversations[] = [
                'partner'      => $partner,
                'lastMessage'  => $lastMessage,
                'unreadCount'  => $unreadCount,
            ];
        }

        return $conversations;
    }

    /**
     * Count total unread messages for a user.
     */
    public function countUnreadFor(User $user): int
    {
        return (int) $this->createQueryBuilder('m')
            ->select('COUNT(m.id)')
            ->where('m.receiver = :user')
            ->andWhere('m.isRead = false')
            ->setParameter('user', $user)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Count unread messages from a specific sender to a specific receiver.
     */
    public function countUnreadFromUser(User $sender, User $receiver): int
    {
        return (int) $this->createQueryBuilder('m')
            ->select('COUNT(m.id)')
            ->where('m.sender = :sender')
            ->andWhere('m.receiver = :receiver')
            ->andWhere('m.isRead = false')
            ->setParameter('sender', $sender)
            ->setParameter('receiver', $receiver)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Mark all messages from $sender to $receiver as read.
     */
    public function markConversationAsRead(User $sender, User $receiver): void
    {
        $this->createQueryBuilder('m')
            ->update()
            ->set('m.isRead', 'true')
            ->set('m.readAt', ':now')
            ->where('m.sender = :sender')
            ->andWhere('m.receiver = :receiver')
            ->andWhere('m.isRead = false')
            ->setParameter('sender', $sender)
            ->setParameter('receiver', $receiver)
            ->setParameter('now', new \DateTime())
            ->getQuery()
            ->execute();
    }
}
