<?php

namespace App\Controller\Admin;

use App\Entity\District;
use App\Repository\DistrictRepository;
use App\Repository\MissionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/districts', name: 'admin_districts_')]
#[IsGranted('ROLE_ADMIN')]
final class DistrictController extends AbstractController
{
    #[Route('', name: 'index')]
    public function index(
        DistrictRepository $districtRepository,
        MissionRepository $missionRepository,
    ): Response {
        return $this->render('admin/districts/index.html.twig', [
            'districts' => $districtRepository->findBy([], ['name' => 'ASC']),
            'missions' => $missionRepository->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'new')]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        MissionRepository $missionRepository,
    ): Response {
        $errors = [];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('new_district', $request->getPayload()->getString('_token'))) {
                $this->addFlash('error', 'Invalid security token. Please try again.');
                return $this->redirectToRoute('admin_districts_new');
            }

            $name = trim($request->getPayload()->getString('name'));
            $leader = trim($request->getPayload()->getString('leader'));
            $missionId = $request->getPayload()->getString('mission');

            if (empty($name)) $errors['name'] = 'Name is required.';
            if (empty($leader)) $errors['leader'] = 'Leader is required.';
            if (empty($missionId)) $errors['mission'] = 'Mission is required.';

            $mission = $missionId ? $missionRepository->find($missionId) : null;
            if ($missionId && !$mission) $errors['mission'] = 'Invalid mission selected.';

            if (empty($errors)) {
                $district = new District();
                $district->setName(htmlspecialchars($name, ENT_QUOTES));
                $district->setLeader(htmlspecialchars($leader, ENT_QUOTES));
                $district->setMission($mission);
                $district->setContactInformation($request->getPayload()->getString('contactInformation') ?: null);

                $em->persist($district);
                $em->flush();

                $this->addFlash('success', 'District created successfully.');
                return $this->redirectToRoute('admin_districts_index');
            }
        }

        return $this->render('admin/districts/form.html.twig', [
            'errors' => $errors,
            'missions' => $missionRepository->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\d+'])]
    public function show(District $district): Response
    {
        return $this->render('admin/districts/show.html.twig', [
            'district' => $district,
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', requirements: ['id' => '\d+'])]
    public function edit(
        District $district,
        Request $request,
        EntityManagerInterface $em,
        MissionRepository $missionRepository,
    ): Response {
        $errors = [];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('edit_district', $request->getPayload()->getString('_token'))) {
                $this->addFlash('error', 'Invalid security token. Please try again.');
                return $this->redirectToRoute('admin_districts_edit', ['id' => $district->getId()]);
            }

            $name = trim($request->getPayload()->getString('name'));
            $leader = trim($request->getPayload()->getString('leader'));
            $missionId = $request->getPayload()->getString('mission');

            if (empty($name)) $errors['name'] = 'Name is required.';
            if (empty($leader)) $errors['leader'] = 'Leader is required.';
            if (empty($missionId)) $errors['mission'] = 'Mission is required.';

            $mission = $missionId ? $missionRepository->find($missionId) : null;
            if ($missionId && !$mission) $errors['mission'] = 'Invalid mission selected.';

            if (empty($errors)) {
                $district->setName(htmlspecialchars($name, ENT_QUOTES));
                $district->setLeader(htmlspecialchars($leader, ENT_QUOTES));
                $district->setMission($mission);
                $district->setContactInformation($request->getPayload()->getString('contactInformation') ?: null);

                $em->flush();

                $this->addFlash('success', 'District updated successfully.');
                return $this->redirectToRoute('admin_districts_index');
            }
        }

        return $this->render('admin/districts/form.html.twig', [
            'district' => $district,
            'errors' => $errors,
            'missions' => $missionRepository->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(District $district, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete', $request->getPayload()->getString('_token'))) {
            $this->addFlash('error', 'Invalid security token.');
            return $this->redirectToRoute('admin_districts_index');
        }

        $em->remove($district);
        $em->flush();

        $this->addFlash('success', 'District deleted successfully.');
        return $this->redirectToRoute('admin_districts_index');
    }
}
