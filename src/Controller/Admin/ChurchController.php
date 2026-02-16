<?php

namespace App\Controller\Admin;

use App\Entity\Church;
use App\Repository\ChurchRepository;
use App\Repository\DistrictRepository;
use App\Repository\MissionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/churches', name: 'admin_churches_')]
#[IsGranted('ROLE_ADMIN')]
final class ChurchController extends AbstractController
{
    #[Route('', name: 'index')]
    public function index(
        ChurchRepository $churchRepository,
        DistrictRepository $districtRepository,
    ): Response {
        return $this->render('admin/churches/index.html.twig', [
            'churches' => $churchRepository->findBy([], ['name' => 'ASC']),
            'districts' => $districtRepository->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'new')]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        MissionRepository $missionRepository,
        DistrictRepository $districtRepository,
    ): Response {
        $errors = [];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('new_church', $request->getPayload()->getString('_token'))) {
                $this->addFlash('error', 'Invalid security token. Please try again.');
                return $this->redirectToRoute('admin_churches_new');
            }

            $name = trim($request->getPayload()->getString('name'));
            $leader = trim($request->getPayload()->getString('leader'));
            $missionId = $request->getPayload()->getString('mission');
            $districtId = $request->getPayload()->getString('district');

            if (empty($name)) $errors['name'] = 'Name is required.';
            if (empty($leader)) $errors['leader'] = 'Leader is required.';
            if (empty($missionId)) $errors['mission'] = 'Mission is required.';
            if (empty($districtId)) $errors['district'] = 'District is required.';

            $mission = $missionId ? $missionRepository->find($missionId) : null;
            if ($missionId && !$mission) $errors['mission'] = 'Invalid mission selected.';

            $district = $districtId ? $districtRepository->find($districtId) : null;
            if ($districtId && !$district) $errors['district'] = 'Invalid district selected.';

            if (empty($errors)) {
                $church = new Church();
                $church->setName(htmlspecialchars($name, ENT_QUOTES));
                $church->setLeader(htmlspecialchars($leader, ENT_QUOTES));
                $church->setMission($mission);
                $church->setDistrict($district);
                $church->setRegion($request->getPayload()->getString('region') ?: null);
                $church->setProvince($request->getPayload()->getString('province') ?: null);
                $church->setMunicipality($request->getPayload()->getString('municipality') ?: null);
                $church->setBarangay($request->getPayload()->getString('barangay') ?: null);
                $church->setAddress($request->getPayload()->getString('address') ?: null);

                $em->persist($church);
                $em->flush();

                $this->addFlash('success', 'Church created successfully.');
                return $this->redirectToRoute('admin_churches_index');
            }
        }

        return $this->render('admin/churches/form.html.twig', [
            'errors' => $errors,
            'missions' => $missionRepository->findBy([], ['name' => 'ASC']),
            'districts' => $districtRepository->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\d+'])]
    public function show(Church $church): Response
    {
        return $this->render('admin/churches/show.html.twig', [
            'church' => $church,
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', requirements: ['id' => '\d+'])]
    public function edit(
        Church $church,
        Request $request,
        EntityManagerInterface $em,
        MissionRepository $missionRepository,
        DistrictRepository $districtRepository,
    ): Response {
        $errors = [];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('edit_church', $request->getPayload()->getString('_token'))) {
                $this->addFlash('error', 'Invalid security token. Please try again.');
                return $this->redirectToRoute('admin_churches_edit', ['id' => $church->getId()]);
            }

            $name = trim($request->getPayload()->getString('name'));
            $leader = trim($request->getPayload()->getString('leader'));
            $missionId = $request->getPayload()->getString('mission');
            $districtId = $request->getPayload()->getString('district');

            if (empty($name)) $errors['name'] = 'Name is required.';
            if (empty($leader)) $errors['leader'] = 'Leader is required.';
            if (empty($missionId)) $errors['mission'] = 'Mission is required.';
            if (empty($districtId)) $errors['district'] = 'District is required.';

            $mission = $missionId ? $missionRepository->find($missionId) : null;
            if ($missionId && !$mission) $errors['mission'] = 'Invalid mission selected.';

            $district = $districtId ? $districtRepository->find($districtId) : null;
            if ($districtId && !$district) $errors['district'] = 'Invalid district selected.';

            if (empty($errors)) {
                $church->setName(htmlspecialchars($name, ENT_QUOTES));
                $church->setLeader(htmlspecialchars($leader, ENT_QUOTES));
                $church->setMission($mission);
                $church->setDistrict($district);
                $church->setRegion($request->getPayload()->getString('region') ?: null);
                $church->setProvince($request->getPayload()->getString('province') ?: null);
                $church->setMunicipality($request->getPayload()->getString('municipality') ?: null);
                $church->setBarangay($request->getPayload()->getString('barangay') ?: null);
                $church->setAddress($request->getPayload()->getString('address') ?: null);

                $em->flush();

                $this->addFlash('success', 'Church updated successfully.');
                return $this->redirectToRoute('admin_churches_index');
            }
        }

        return $this->render('admin/churches/form.html.twig', [
            'church' => $church,
            'errors' => $errors,
            'missions' => $missionRepository->findBy([], ['name' => 'ASC']),
            'districts' => $districtRepository->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Church $church, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete', $request->getPayload()->getString('_token'))) {
            $this->addFlash('error', 'Invalid security token.');
            return $this->redirectToRoute('admin_churches_index');
        }

        $em->remove($church);
        $em->flush();

        $this->addFlash('success', 'Church deleted successfully.');
        return $this->redirectToRoute('admin_churches_index');
    }
}
