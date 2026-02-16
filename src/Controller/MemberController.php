<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\FriendshipRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class MemberController extends AbstractController
{
    private const RESULTS_PER_PAGE = 12;

    #[Route('/members', name: 'app_members')]
    #[IsGranted('ROLE_USER')]
    public function index(
        Request $request,
        UserRepository $userRepository,
        FriendshipRepository $friendshipRepository,
    ): Response {
        /** @var User $currentUser */
        $currentUser = $this->getUser();

        $query = trim($request->query->getString('q', ''));
        $page  = max(1, $request->query->getInt('page', 1));
        $offset = ($page - 1) * self::RESULTS_PER_PAGE;

        $totalResults = $userRepository->countSearchMembers($query, $currentUser);
        $totalPages   = max(1, (int) ceil($totalResults / self::RESULTS_PER_PAGE));
        $page         = min($page, $totalPages);

        $members = $userRepository->searchMembers($query, $currentUser, self::RESULTS_PER_PAGE, $offset);

        // Build friendship status map for displayed members
        $friendshipMap = $friendshipRepository->getFriendshipStatusMap($currentUser, $members);
        $pendingCount  = $friendshipRepository->countPendingFor($currentUser);

        return $this->render('home/members.html.twig', [
            'members'       => $members,
            'query'         => $query,
            'currentPage'   => $page,
            'totalPages'    => $totalPages,
            'totalResults'  => $totalResults,
            'friendshipMap' => $friendshipMap,
            'pendingCount'  => $pendingCount,
        ]);
    }
}
