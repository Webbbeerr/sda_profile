<?php

namespace App\Controller\Admin;

use App\Entity\Mission;
use App\Repository\MissionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/missions', name: 'admin_missions_')]
#[IsGranted('ROLE_ADMIN')]
final class MissionController extends AbstractController
{
    #[Route('', name: 'index')]
    public function index(MissionRepository $missionRepository): Response
    {
        return $this->render('admin/missions/index.html.twig', [
            'missions' => $missionRepository->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'new')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $errors = [];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('new_mission', $request->getPayload()->getString('_token'))) {
                $this->addFlash('error', 'Invalid security token. Please try again.');
                return $this->redirectToRoute('admin_missions_new');
            }

            $name = trim($request->getPayload()->getString('name'));
            $leader = trim($request->getPayload()->getString('leader'));

            if (empty($name)) $errors['name'] = 'Name is required.';
            if (empty($leader)) $errors['leader'] = 'Leader is required.';

            if (empty($errors)) {
                $mission = new Mission();
                $mission->setName(htmlspecialchars($name, ENT_QUOTES));
                $mission->setLeader(htmlspecialchars($leader, ENT_QUOTES));
                $mission->setRegion($request->getPayload()->getString('region') ?: null);
                $mission->setProvince($request->getPayload()->getString('province') ?: null);
                $mission->setMunicipality($request->getPayload()->getString('municipality') ?: null);
                $mission->setBarangay($request->getPayload()->getString('barangay') ?: null);
                $mission->setContactInformation($request->getPayload()->getString('contactInformation') ?: null);

                $em->persist($mission);
                $em->flush();

                $this->addFlash('success', 'Mission created successfully.');
                return $this->redirectToRoute('admin_missions_index');
            }
        }

        return $this->render('admin/missions/form.html.twig', [
            'errors' => $errors,
        ]);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\d+'])]
    public function show(Mission $mission): Response
    {
        return $this->render('admin/missions/show.html.twig', [
            'mission' => $mission,
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', requirements: ['id' => '\d+'])]
    public function edit(Mission $mission, Request $request, EntityManagerInterface $em): Response
    {
        $errors = [];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('edit_mission', $request->getPayload()->getString('_token'))) {
                $this->addFlash('error', 'Invalid security token. Please try again.');
                return $this->redirectToRoute('admin_missions_edit', ['id' => $mission->getId()]);
            }

            $name = trim($request->getPayload()->getString('name'));
            $leader = trim($request->getPayload()->getString('leader'));

            if (empty($name)) $errors['name'] = 'Name is required.';
            if (empty($leader)) $errors['leader'] = 'Leader is required.';

            if (empty($errors)) {
                $mission->setName(htmlspecialchars($name, ENT_QUOTES));
                $mission->setLeader(htmlspecialchars($leader, ENT_QUOTES));
                $mission->setRegion($request->getPayload()->getString('region') ?: null);
                $mission->setProvince($request->getPayload()->getString('province') ?: null);
                $mission->setMunicipality($request->getPayload()->getString('municipality') ?: null);
                $mission->setBarangay($request->getPayload()->getString('barangay') ?: null);
                $mission->setContactInformation($request->getPayload()->getString('contactInformation') ?: null);

                $em->flush();

                $this->addFlash('success', 'Mission updated successfully.');
                return $this->redirectToRoute('admin_missions_index');
            }
        }

        return $this->render('admin/missions/form.html.twig', [
            'mission' => $mission,
            'errors' => $errors,
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Mission $mission, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete', $request->getPayload()->getString('_token'))) {
            $this->addFlash('error', 'Invalid security token.');
            return $this->redirectToRoute('admin_missions_index');
        }

        $em->remove($mission);
        $em->flush();

        $this->addFlash('success', 'Mission deleted successfully.');
        return $this->redirectToRoute('admin_missions_index');
    }
}
