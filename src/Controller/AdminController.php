<?php

namespace App\Controller;

use App\Repository\ChurchRepository;
use App\Repository\DistrictRepository;
use App\Repository\MissionRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin', name: 'admin_')]
#[IsGranted('ROLE_ADMIN')]
final class AdminController extends AbstractController
{
    #[Route('', name: 'dashboard')]
    public function dashboard(
        UserRepository $userRepository,
        MissionRepository $missionRepository,
        DistrictRepository $districtRepository,
        ChurchRepository $churchRepository,
    ): Response {
        return $this->render('admin/dashboard.html.twig', [
            'totalMembers' => $userRepository->count([]),
            'totalMissions' => $missionRepository->count([]),
            'totalDistricts' => $districtRepository->count([]),
            'totalChurches' => $churchRepository->count([]),
            'recentMembers' => $userRepository->findBy([], ['id' => 'DESC'], 5),
            'membershipStatus' => $userRepository->countByMembershipStatus(),
            'ageGroups' => $userRepository->countByAgeGroup(),
            'topChurches' => $churchRepository->findTopByMemberCount(5),
            'unassignedMembers' => $userRepository->countWithoutChurch(),
        ]);
    }
}
