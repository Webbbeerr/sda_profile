<?php

namespace App\Controller;

use App\Entity\Friendship;
use App\Entity\User;
use App\Repository\FriendshipRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/friends')]
#[IsGranted('ROLE_USER')]
final class FriendshipController extends AbstractController
{
    /**
     * My friends list (accepted).
     */
    #[Route('', name: 'app_friends')]
    public function index(FriendshipRepository $friendshipRepo): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $friendships   = $friendshipRepo->findFriendsOf($user);
        $pendingCount  = $friendshipRepo->countPendingFor($user);

        return $this->render('home/friends.html.twig', [
            'friendships'  => $friendships,
            'pendingCount' => $pendingCount,
        ]);
    }

    /**
     * Pending friend requests (received + sent).
     */
    #[Route('/requests', name: 'app_friend_requests')]
    public function requests(FriendshipRepository $friendshipRepo): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $received     = $friendshipRepo->findPendingReceivedFor($user);
        $sent         = $friendshipRepo->findPendingSentBy($user);
        $pendingCount = count($received);

        return $this->render('home/friend_requests.html.twig', [
            'received'     => $received,
            'sent'         => $sent,
            'pendingCount' => $pendingCount,
        ]);
    }

    /**
     * Send a friend request.
     */
    #[Route('/request/{id}', name: 'app_friend_send', methods: ['POST'])]
    public function sendRequest(
        int $id,
        Request $request,
        UserRepository $userRepo,
        FriendshipRepository $friendshipRepo,
        EntityManagerInterface $em,
    ): Response {
        /** @var User $currentUser */
        $currentUser = $this->getUser();

        if (!$this->isCsrfTokenValid('friend_request', $request->request->getString('_token'))) {
            $this->addFlash('error', 'Invalid security token.');
            return $this->redirectToRoute('app_members');
        }

        $targetUser = $userRepo->find($id);
        if (!$targetUser || $targetUser->getId() === $currentUser->getId()) {
            $this->addFlash('error', 'Invalid user.');
            return $this->redirectToRoute('app_members');
        }

        // Check for existing friendship
        $existing = $friendshipRepo->findBetween($currentUser, $targetUser);
        if ($existing) {
            $this->addFlash('error', 'A friend request already exists with this user.');
            return $this->redirect($request->headers->get('referer', $this->generateUrl('app_members')));
        }

        $friendship = new Friendship();
        $friendship->setRequester($currentUser);
        $friendship->setAddressee($targetUser);
        $friendship->setStatus(Friendship::STATUS_PENDING);

        $em->persist($friendship);
        $em->flush();

        $this->addFlash('success', 'Friend request sent to ' . $targetUser->getFullName() . '.');
        return $this->redirect($request->headers->get('referer', $this->generateUrl('app_members')));
    }

    /**
     * Accept a friend request.
     */
    #[Route('/accept/{id}', name: 'app_friend_accept', methods: ['POST'])]
    public function accept(
        int $id,
        Request $request,
        FriendshipRepository $friendshipRepo,
        EntityManagerInterface $em,
    ): Response {
        /** @var User $currentUser */
        $currentUser = $this->getUser();

        if (!$this->isCsrfTokenValid('friend_action', $request->request->getString('_token'))) {
            $this->addFlash('error', 'Invalid security token.');
            return $this->redirectToRoute('app_friend_requests');
        }

        $friendship = $friendshipRepo->find($id);
        if (!$friendship || $friendship->getAddressee()->getId() !== $currentUser->getId() || !$friendship->isPending()) {
            $this->addFlash('error', 'Invalid friend request.');
            return $this->redirectToRoute('app_friend_requests');
        }

        $friendship->setStatus(Friendship::STATUS_ACCEPTED);
        $em->flush();

        $this->addFlash('success', 'You are now friends with ' . $friendship->getRequester()->getFullName() . '!');
        return $this->redirectToRoute('app_friend_requests');
    }

    /**
     * Decline a friend request.
     */
    #[Route('/decline/{id}', name: 'app_friend_decline', methods: ['POST'])]
    public function decline(
        int $id,
        Request $request,
        FriendshipRepository $friendshipRepo,
        EntityManagerInterface $em,
    ): Response {
        /** @var User $currentUser */
        $currentUser = $this->getUser();

        if (!$this->isCsrfTokenValid('friend_action', $request->request->getString('_token'))) {
            $this->addFlash('error', 'Invalid security token.');
            return $this->redirectToRoute('app_friend_requests');
        }

        $friendship = $friendshipRepo->find($id);
        if (!$friendship || $friendship->getAddressee()->getId() !== $currentUser->getId() || !$friendship->isPending()) {
            $this->addFlash('error', 'Invalid friend request.');
            return $this->redirectToRoute('app_friend_requests');
        }

        $em->remove($friendship);
        $em->flush();

        $this->addFlash('success', 'Friend request declined.');
        return $this->redirectToRoute('app_friend_requests');
    }

    /**
     * Cancel a sent friend request.
     */
    #[Route('/cancel/{id}', name: 'app_friend_cancel', methods: ['POST'])]
    public function cancel(
        int $id,
        Request $request,
        FriendshipRepository $friendshipRepo,
        EntityManagerInterface $em,
    ): Response {
        /** @var User $currentUser */
        $currentUser = $this->getUser();

        if (!$this->isCsrfTokenValid('friend_action', $request->request->getString('_token'))) {
            $this->addFlash('error', 'Invalid security token.');
            return $this->redirectToRoute('app_friend_requests');
        }

        $friendship = $friendshipRepo->find($id);
        if (!$friendship || $friendship->getRequester()->getId() !== $currentUser->getId() || !$friendship->isPending()) {
            $this->addFlash('error', 'Invalid request.');
            return $this->redirectToRoute('app_friend_requests');
        }

        $em->remove($friendship);
        $em->flush();

        $this->addFlash('success', 'Friend request cancelled.');
        return $this->redirect($request->headers->get('referer', $this->generateUrl('app_friend_requests')));
    }

    /**
     * Unfriend (remove an accepted friendship).
     */
    #[Route('/remove/{id}', name: 'app_friend_remove', methods: ['POST'])]
    public function remove(
        int $id,
        Request $request,
        FriendshipRepository $friendshipRepo,
        EntityManagerInterface $em,
    ): Response {
        /** @var User $currentUser */
        $currentUser = $this->getUser();

        if (!$this->isCsrfTokenValid('friend_action', $request->request->getString('_token'))) {
            $this->addFlash('error', 'Invalid security token.');
            return $this->redirectToRoute('app_friends');
        }

        $friendship = $friendshipRepo->find($id);
        if (!$friendship || !$friendship->isAccepted()) {
            $this->addFlash('error', 'Invalid friendship.');
            return $this->redirectToRoute('app_friends');
        }

        // Ensure current user is part of this friendship
        $isInvolved = $friendship->getRequester()->getId() === $currentUser->getId()
                   || $friendship->getAddressee()->getId() === $currentUser->getId();
        if (!$isInvolved) {
            $this->addFlash('error', 'Invalid friendship.');
            return $this->redirectToRoute('app_friends');
        }

        $otherName = $friendship->getOtherUser($currentUser)->getFullName();
        $em->remove($friendship);
        $em->flush();

        $this->addFlash('success', $otherName . ' has been removed from your friends.');
        return $this->redirectToRoute('app_friends');
    }
}
