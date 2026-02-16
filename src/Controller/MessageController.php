<?php

namespace App\Controller;

use App\Entity\Friendship;
use App\Entity\Message;
use App\Entity\User;
use App\Repository\FriendshipRepository;
use App\Repository\MessageRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class MessageController extends AbstractController
{
    /**
     * Conversations list — inbox.
     */
    #[Route('/messages', name: 'app_messages')]
    public function index(MessageRepository $messageRepository): Response
    {
        /** @var User $currentUser */
        $currentUser = $this->getUser();

        $conversations = $messageRepository->findConversations($currentUser);
        $unreadTotal   = $messageRepository->countUnreadFor($currentUser);

        return $this->render('home/messages.html.twig', [
            'conversations' => $conversations,
            'unreadTotal'   => $unreadTotal,
        ]);
    }

    /**
     * Single conversation / chat view with a friend.
     */
    #[Route('/messages/{id}', name: 'app_conversation', requirements: ['id' => '\d+'])]
    public function conversation(
        int $id,
        UserRepository $userRepository,
        FriendshipRepository $friendshipRepository,
        MessageRepository $messageRepository,
    ): Response {
        /** @var User $currentUser */
        $currentUser = $this->getUser();

        $partner = $userRepository->find($id);
        if (!$partner || $partner === $currentUser) {
            $this->addFlash('error', 'User not found.');
            return $this->redirectToRoute('app_messages');
        }

        // Only allow messaging between accepted friends
        $friendship = $friendshipRepository->findBetween($currentUser, $partner);
        if (!$friendship || $friendship->getStatus() !== Friendship::STATUS_ACCEPTED) {
            $this->addFlash('error', 'You can only message your friends.');
            return $this->redirectToRoute('app_messages');
        }

        // Mark incoming messages as read
        $messageRepository->markConversationAsRead($partner, $currentUser);

        // Load messages (newest first, then reverse for display)
        $messages = $messageRepository->findConversation($currentUser, $partner, 100);
        $messages = array_reverse($messages);

        $unreadTotal = $messageRepository->countUnreadFor($currentUser);

        return $this->render('home/conversation.html.twig', [
            'partner'    => $partner,
            'messages'   => $messages,
            'unreadTotal' => $unreadTotal,
        ]);
    }

    /**
     * Send a message to a friend.
     */
    #[Route('/messages/{id}/send', name: 'app_message_send', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function send(
        int $id,
        Request $request,
        UserRepository $userRepository,
        FriendshipRepository $friendshipRepository,
        EntityManagerInterface $em,
    ): Response {
        /** @var User $currentUser */
        $currentUser = $this->getUser();

        if (!$this->isCsrfTokenValid('send_message', $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid security token.');
            return $this->redirectToRoute('app_messages');
        }

        $partner = $userRepository->find($id);
        if (!$partner || $partner === $currentUser) {
            $this->addFlash('error', 'User not found.');
            return $this->redirectToRoute('app_messages');
        }

        $friendship = $friendshipRepository->findBetween($currentUser, $partner);
        if (!$friendship || $friendship->getStatus() !== Friendship::STATUS_ACCEPTED) {
            $this->addFlash('error', 'You can only message your friends.');
            return $this->redirectToRoute('app_messages');
        }

        $content = trim($request->request->getString('content', ''));
        if ($content === '') {
            return $this->redirectToRoute('app_conversation', ['id' => $id]);
        }

        // Limit message length
        if (mb_strlen($content) > 5000) {
            $content = mb_substr($content, 0, 5000);
        }

        $message = new Message();
        $message->setSender($currentUser);
        $message->setReceiver($partner);
        $message->setContent($content);

        $em->persist($message);
        $em->flush();

        return $this->redirectToRoute('app_conversation', ['id' => $id]);
    }

    // ── API endpoints for JS polling ────────────────────────

    /**
     * Poll for new messages in a conversation (returns JSON).
     */
    #[Route('/api/messages/{id}/poll', name: 'api_messages_poll', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function pollMessages(
        int $id,
        Request $request,
        UserRepository $userRepository,
        FriendshipRepository $friendshipRepository,
        MessageRepository $messageRepository,
    ): JsonResponse {
        /** @var User $currentUser */
        $currentUser = $this->getUser();

        $partner = $userRepository->find($id);
        if (!$partner) {
            return $this->json(['error' => 'User not found'], 404);
        }

        $friendship = $friendshipRepository->findBetween($currentUser, $partner);
        if (!$friendship || $friendship->getStatus() !== Friendship::STATUS_ACCEPTED) {
            return $this->json(['error' => 'Not friends'], 403);
        }

        $afterTimestamp = $request->query->getString('after', '');
        if ($afterTimestamp === '') {
            return $this->json(['messages' => []]);
        }

        try {
            $after = new \DateTime($afterTimestamp);
        } catch (\Exception) {
            return $this->json(['error' => 'Invalid timestamp'], 400);
        }

        $newMessages = $messageRepository->findNewMessages($currentUser, $partner, $after);

        // Mark incoming ones as read
        $messageRepository->markConversationAsRead($partner, $currentUser);

        $data = [];
        foreach ($newMessages as $msg) {
            $data[] = [
                'id'        => $msg->getId(),
                'senderId'  => $msg->getSender()->getId(),
                'senderName'=> $msg->getSender()->getFullName(),
                'senderInitials' => strtoupper(substr($msg->getSender()->getFirstName(), 0, 1) . substr($msg->getSender()->getLastName(), 0, 1)),
                'content'   => htmlspecialchars($msg->getContent(), ENT_QUOTES, 'UTF-8'),
                'createdAt' => $msg->getCreatedAt()->format('Y-m-d H:i:s'),
                'time'      => $msg->getCreatedAt()->format('g:i A'),
                'isMine'    => $msg->getSender()->getId() === $currentUser->getId(),
            ];
        }

        return $this->json(['messages' => $data]);
    }

    /**
     * Get total unread message count (for navbar badge via JS polling).
     */
    #[Route('/api/messages/unread-count', name: 'api_messages_unread', methods: ['GET'])]
    public function unreadCount(MessageRepository $messageRepository): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $this->getUser();

        return $this->json([
            'count' => $messageRepository->countUnreadFor($currentUser),
        ]);
    }
}
