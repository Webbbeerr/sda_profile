<?php

namespace App\Controller;

use App\Repository\AnnouncementRepository;
use App\Repository\ChurchRepository;
use App\Repository\DistrictRepository;
use App\Repository\MissionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use App\Entity\User;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_root')]
    public function root(): RedirectResponse
    {
        // Send admins straight to the dashboard
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('admin_dashboard');
        }

        return $this->redirectToRoute('app_home');
    }

    #[Route('/home', name: 'app_home')]
    #[IsGranted('ROLE_USER')]
    public function index(AnnouncementRepository $announcementRepository): Response
    {
        // Redirect admins to dashboard even if they visit /home directly
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('admin_dashboard');
        }

        /** @var User $user */
        $user = $this->getUser();

        // Announcements visible to this user (public + their mission)
        $announcements = $announcementRepository->findVisibleToMission($user->getMission());

        // Profile completeness calculation
        $profileFields = [
            'firstName'  => !empty($user->getFirstName()),
            'lastName'   => !empty($user->getLastName()),
            'email'      => !empty($user->getEmail()),
            'phone'      => !empty($user->getPhoneNumber()),
            'dob'        => $user->getDateOfBirth() !== null,
            'church'     => $user->getChurch() !== null,
            'district'   => $user->getDistrict() !== null,
            'mission'    => $user->getMission() !== null,
            'membership' => $user->getDateOfMembership() !== null,
        ];
        $filled = count(array_filter($profileFields));
        $total  = count($profileFields);
        $completeness = (int) round(($filled / $total) * 100);

        return $this->render('home/index.html.twig', [
            'announcements' => $announcements,
            'profileFields' => $profileFields,
            'completeness'  => $completeness,
        ]);
    }

    #[Route('/announcements', name: 'app_announcements')]
    #[IsGranted('ROLE_USER')]
    public function announcements(AnnouncementRepository $announcementRepository): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $announcements = $announcementRepository->findVisibleToMission($user->getMission());

        return $this->render('home/announcements.html.twig', [
            'announcements' => $announcements,
        ]);
    }

    #[Route('/profile/edit', name: 'app_profile_edit')]
    #[IsGranted('ROLE_USER')]
    public function editProfile(
        Request $request,
        EntityManagerInterface $em,
        MissionRepository $missionRepository,
        DistrictRepository $districtRepository,
        ChurchRepository $churchRepository,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        $errors = [];
        $isAdmin = $this->isGranted('ROLE_ADMIN');

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('edit_profile', $request->getPayload()->getString('_token'))) {
                $this->addFlash('error', 'Invalid security token. Please try again.');
                return $this->redirectToRoute('app_profile_edit');
            }

            $firstName  = trim($request->getPayload()->getString('firstName'));
            $middleName = trim($request->getPayload()->getString('middleName'));
            $lastName   = trim($request->getPayload()->getString('lastName'));
            $phone      = trim($request->getPayload()->getString('phoneNumber'));
            $gender     = trim($request->getPayload()->getString('gender'));
            $address    = trim($request->getPayload()->getString('address'));

            if (empty($firstName)) $errors['firstName'] = 'First name is required.';
            if (empty($lastName))  $errors['lastName']  = 'Last name is required.';

            if (empty($errors)) {
                $user->setFirstName(htmlspecialchars($firstName, ENT_QUOTES));
                $user->setMiddleName($middleName ? htmlspecialchars($middleName, ENT_QUOTES) : null);
                $user->setLastName(htmlspecialchars($lastName, ENT_QUOTES));
                $user->setPhoneNumber($phone ? htmlspecialchars($phone, ENT_QUOTES) : null);
                $user->setGender($gender ?: null);
                $user->setAddress($address ? htmlspecialchars($address, ENT_QUOTES) : null);

                // Date of birth — any user can set their own
                $dob = $request->getPayload()->getString('dateOfBirth');
                $user->setDateOfBirth($dob ? new \DateTime($dob) : null);

                // Admin-only fields: church hierarchy, membership
                if ($isAdmin) {
                    $missionId = $request->getPayload()->getString('mission');
                    $user->setMission($missionId ? $missionRepository->find($missionId) : null);

                    $districtId = $request->getPayload()->getString('district');
                    $user->setDistrict($districtId ? $districtRepository->find($districtId) : null);

                    $churchId = $request->getPayload()->getString('church');
                    $user->setChurch($churchId ? $churchRepository->find($churchId) : null);

                    $user->setMembershipStatus($request->getPayload()->getString('membershipStatus') ?: null);

                    $dom = $request->getPayload()->getString('dateOfMembership');
                    $user->setDateOfMembership($dom ? new \DateTime($dom) : null);
                }

                $em->flush();

                $this->addFlash('success', 'Profile updated successfully.');
                return $this->redirectToRoute('app_profile');
            }
        }

        $template = $isAdmin
            ? 'admin/profile/edit.html.twig'
            : 'home/edit_profile.html.twig';

        $params = ['errors' => $errors];

        if ($isAdmin) {
            $params['missions']  = $missionRepository->findBy([], ['name' => 'ASC']);
            $params['districts'] = $districtRepository->findBy([], ['name' => 'ASC']);
            $params['churches']  = $churchRepository->findBy([], ['name' => 'ASC']);
        }

        return $this->render($template, $params);
    }

    #[Route('/profile', name: 'app_profile')]
    #[IsGranted('ROLE_USER')]
    public function profile(): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        // Profile completeness (reuse same logic)
        $profileFields = [
            'firstName'  => !empty($user->getFirstName()),
            'lastName'   => !empty($user->getLastName()),
            'email'      => !empty($user->getEmail()),
            'phone'      => !empty($user->getPhoneNumber()),
            'dob'        => $user->getDateOfBirth() !== null,
            'church'     => $user->getChurch() !== null,
            'district'   => $user->getDistrict() !== null,
            'mission'    => $user->getMission() !== null,
            'membership' => $user->getDateOfMembership() !== null,
        ];
        $filled = count(array_filter($profileFields));
        $total  = count($profileFields);
        $completeness = (int) round(($filled / $total) * 100);

        $template = $this->isGranted('ROLE_ADMIN')
            ? 'admin/profile/index.html.twig'
            : 'home/profile.html.twig';

        return $this->render($template, [
            'profileFields' => $profileFields,
            'completeness'  => $completeness,
        ]);
    }

    #[Route('/profile/change-password', name: 'app_change_password')]
    #[IsGranted('ROLE_USER')]
    public function changePassword(
        Request $request,
        UserPasswordHasherInterface $hasher,
        EntityManagerInterface $em,
    ): Response {

        /** @var User $user */
        $user = $this->getUser();
        $errors = [];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('change_password', $request->getPayload()->getString('_token'))) {
                $this->addFlash('error', 'Invalid security token. Please try again.');
                return $this->redirectToRoute('app_change_password');
            }

            $currentPassword = $request->getPayload()->getString('currentPassword');
            $newPassword     = $request->getPayload()->getString('newPassword');
            $confirmPassword = $request->getPayload()->getString('confirmPassword');

            // Validate current password
            if (!$hasher->isPasswordValid($user, $currentPassword)) {
                $errors['currentPassword'] = 'Current password is incorrect.';
            }

            // Validate new password
            if (strlen($newPassword) < 8) {
                $errors['newPassword'] = 'New password must be at least 8 characters.';
            }

            // Validate confirmation
            if ($newPassword !== $confirmPassword) {
                $errors['confirmPassword'] = 'Passwords do not match.';
            }

            if (empty($errors)) {
                $user->setPassword($hasher->hashPassword($user, $newPassword));
                $em->flush();

                $this->addFlash('success', 'Your password has been changed successfully.');
                return $this->redirectToRoute('app_profile');
            }
        }

        $template = $this->isGranted('ROLE_ADMIN')
            ? 'admin/profile/change_password.html.twig'
            : 'home/change_password.html.twig';

        return $this->render($template, [
            'errors' => $errors,
        ]);
    }
}
