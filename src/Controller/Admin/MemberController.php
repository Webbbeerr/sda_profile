<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Repository\ChurchRepository;
use App\Repository\DistrictRepository;
use App\Repository\MissionRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/members', name: 'admin_members_')]
#[IsGranted('ROLE_ADMIN')]
final class MemberController extends AbstractController
{
    #[Route('', name: 'index')]
    public function index(
        UserRepository $userRepository,
        ChurchRepository $churchRepository,
    ): Response {
        return $this->render('admin/members/index.html.twig', [
            'members' => $userRepository->findBy([], ['lastName' => 'ASC', 'firstName' => 'ASC']),
            'churches' => $churchRepository->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'new')]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $passwordHasher,
        MissionRepository $missionRepository,
        DistrictRepository $districtRepository,
        ChurchRepository $churchRepository,
    ): Response {
        $errors = [];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('new_member', $request->getPayload()->getString('_token'))) {
                $this->addFlash('error', 'Invalid security token. Please try again.');
                return $this->redirectToRoute('admin_members_new');
            }

            $firstName = trim($request->getPayload()->getString('firstName'));
            $lastName = trim($request->getPayload()->getString('lastName'));
            $email = trim($request->getPayload()->getString('email'));
            $password = $request->getPayload()->getString('password');
            $confirmPassword = $request->getPayload()->getString('confirmPassword');

            if (empty($firstName)) $errors['firstName'] = 'First name is required.';
            if (empty($lastName)) $errors['lastName'] = 'Last name is required.';
            if (empty($email)) $errors['email'] = 'Email is required.';
            if (empty($password)) $errors['password'] = 'Password is required.';
            elseif (strlen($password) < 8) $errors['password'] = 'Password must be at least 8 characters.';
            if ($password !== $confirmPassword) $errors['confirmPassword'] = 'Passwords do not match.';

            if (empty($errors)) {
                $user = new User();
                $user->setFirstName(htmlspecialchars($firstName, ENT_QUOTES));
                $user->setLastName(htmlspecialchars($lastName, ENT_QUOTES));
                $user->setEmail($email);
                $user->setPassword($passwordHasher->hashPassword($user, $password));
                $user->setRole((int) $request->getPayload()->getString('role', '1'));
                $user->setPhoneNumber($request->getPayload()->getString('phoneNumber') ?: null);
                $user->setMembershipStatus($request->getPayload()->getString('membershipStatus', 'Active'));

                $dob = $request->getPayload()->getString('dateOfBirth');
                if ($dob) {
                    $user->setDateOfBirth(new \DateTime($dob));
                }

                $dom = $request->getPayload()->getString('dateOfMembership');
                if ($dom) {
                    $user->setDateOfMembership(new \DateTime($dom));
                }

                $missionId = $request->getPayload()->getString('mission');
                if ($missionId) {
                    $user->setMission($missionRepository->find($missionId));
                }

                $districtId = $request->getPayload()->getString('district');
                if ($districtId) {
                    $user->setDistrict($districtRepository->find($districtId));
                }

                $churchId = $request->getPayload()->getString('church');
                if ($churchId) {
                    $user->setChurch($churchRepository->find($churchId));
                }

                $em->persist($user);
                $em->flush();

                $this->addFlash('success', 'Member created successfully.');
                return $this->redirectToRoute('admin_members_index');
            }
        }

        return $this->render('admin/members/form.html.twig', [
            'errors' => $errors,
            'missions' => $missionRepository->findBy([], ['name' => 'ASC']),
            'districts' => $districtRepository->findBy([], ['name' => 'ASC']),
            'churches' => $churchRepository->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\d+'])]
    public function show(User $member): Response
    {
        return $this->render('admin/members/show.html.twig', [
            'member' => $member,
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', requirements: ['id' => '\d+'])]
    public function edit(
        User $member,
        Request $request,
        EntityManagerInterface $em,
        MissionRepository $missionRepository,
        DistrictRepository $districtRepository,
        ChurchRepository $churchRepository,
    ): Response {
        $errors = [];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('edit_member', $request->getPayload()->getString('_token'))) {
                $this->addFlash('error', 'Invalid security token. Please try again.');
                return $this->redirectToRoute('admin_members_edit', ['id' => $member->getId()]);
            }

            $firstName = trim($request->getPayload()->getString('firstName'));
            $lastName = trim($request->getPayload()->getString('lastName'));
            $email = trim($request->getPayload()->getString('email'));

            if (empty($firstName)) $errors['firstName'] = 'First name is required.';
            if (empty($lastName)) $errors['lastName'] = 'Last name is required.';
            if (empty($email)) $errors['email'] = 'Email is required.';

            if (empty($errors)) {
                $member->setFirstName(htmlspecialchars($firstName, ENT_QUOTES));
                $member->setLastName(htmlspecialchars($lastName, ENT_QUOTES));
                $member->setEmail($email);
                $member->setRole((int) $request->getPayload()->getString('role', '1'));
                $member->setPhoneNumber($request->getPayload()->getString('phoneNumber') ?: null);
                $member->setMembershipStatus($request->getPayload()->getString('membershipStatus', 'Active'));

                $dob = $request->getPayload()->getString('dateOfBirth');
                $member->setDateOfBirth($dob ? new \DateTime($dob) : null);

                $dom = $request->getPayload()->getString('dateOfMembership');
                $member->setDateOfMembership($dom ? new \DateTime($dom) : null);

                $missionId = $request->getPayload()->getString('mission');
                $member->setMission($missionId ? $missionRepository->find($missionId) : null);

                $districtId = $request->getPayload()->getString('district');
                $member->setDistrict($districtId ? $districtRepository->find($districtId) : null);

                $churchId = $request->getPayload()->getString('church');
                $member->setChurch($churchId ? $churchRepository->find($churchId) : null);

                $em->flush();

                $this->addFlash('success', 'Member updated successfully.');
                return $this->redirectToRoute('admin_members_index');
            }
        }

        return $this->render('admin/members/form.html.twig', [
            'member' => $member,
            'errors' => $errors,
            'missions' => $missionRepository->findBy([], ['name' => 'ASC']),
            'districts' => $districtRepository->findBy([], ['name' => 'ASC']),
            'churches' => $churchRepository->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(User $member, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete', $request->getPayload()->getString('_token'))) {
            $this->addFlash('error', 'Invalid security token.');
            return $this->redirectToRoute('admin_members_index');
        }

        $em->remove($member);
        $em->flush();

        $this->addFlash('success', 'Member deleted successfully.');
        return $this->redirectToRoute('admin_members_index');
    }
}
