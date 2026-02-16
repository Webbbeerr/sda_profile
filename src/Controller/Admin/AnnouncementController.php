<?php

namespace App\Controller\Admin;

use App\Entity\Announcement;
use App\Repository\AnnouncementRepository;
use App\Repository\MissionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/announcements', name: 'admin_announcements_')]
#[IsGranted('ROLE_ADMIN')]
final class AnnouncementController extends AbstractController
{
    /**
     * Main index – shows mission cards grid + public section card.
     */
    #[Route('', name: 'index')]
    public function index(
        MissionRepository $missionRepository,
        AnnouncementRepository $announcementRepository,
    ): Response {
        $missions = $missionRepository->findBy([], ['name' => 'ASC']);
        $counts = $announcementRepository->countByMission();
        $publicCount = $announcementRepository->countPublic();

        // Map mission id → count for easy lookup in template
        $countMap = [];
        foreach ($counts as $row) {
            $countMap[$row['missionId']] = $row['total'];
        }

        return $this->render('admin/announcements/index.html.twig', [
            'missions' => $missions,
            'countMap' => $countMap,
            'publicCount' => $publicCount,
        ]);
    }

    /**
     * Public announcement feed – visible to all.
     */
    #[Route('/public', name: 'public')]
    public function publicFeed(AnnouncementRepository $announcementRepository): Response
    {
        return $this->render('admin/announcements/feed.html.twig', [
            'announcements' => $announcementRepository->findPublic(),
            'feedTitle' => 'Public Announcements',
            'feedSubtitle' => 'Visible to all missions',
            'isPublic' => true,
            'mission' => null,
        ]);
    }

    /**
     * Mission-specific announcement feed.
     */
    #[Route('/mission/{id}', name: 'mission', requirements: ['id' => '\d+'])]
    public function missionFeed(
        int $id,
        MissionRepository $missionRepository,
        AnnouncementRepository $announcementRepository,
    ): Response {
        $mission = $missionRepository->find($id);
        if (!$mission) {
            throw $this->createNotFoundException('Mission not found.');
        }

        return $this->render('admin/announcements/feed.html.twig', [
            'announcements' => $announcementRepository->findByMission($mission),
            'feedTitle' => $mission->getName(),
            'feedSubtitle' => 'Mission announcements',
            'isPublic' => false,
            'mission' => $mission,
        ]);
    }

    /**
     * Create new announcement.
     * If missionId query param is present → pre-select that mission.
     * If missionId is "public" or empty → public announcement.
     */
    #[Route('/new', name: 'new')]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        MissionRepository $missionRepository,
    ): Response {
        $errors = [];
        $missions = $missionRepository->findBy([], ['name' => 'ASC']);
        $preselectedMissionId = $request->query->get('mission');

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('new_announcement', $request->getPayload()->getString('_token'))) {
                $this->addFlash('error', 'Invalid security token. Please try again.');
                return $this->redirectToRoute('admin_announcements_new');
            }

            $title = trim($request->getPayload()->getString('title'));
            $content = trim($request->getPayload()->getString('content'));
            $missionId = $request->getPayload()->getString('mission_id');
            $isPinned = (bool) $request->getPayload()->getString('is_pinned');

            if (empty($title)) $errors['title'] = 'Title is required.';
            if (empty($content)) $errors['content'] = 'Content is required.';

            if (empty($errors)) {
                $announcement = new Announcement();
                $announcement->setTitle(htmlspecialchars($title, ENT_QUOTES));
                $announcement->setContent(htmlspecialchars($content, ENT_QUOTES));
                $announcement->setAuthor($this->getUser());
                $announcement->setIsPinned($isPinned);

                if ($missionId && $missionId !== 'public') {
                    $mission = $missionRepository->find((int) $missionId);
                    if ($mission) {
                        $announcement->setMission($mission);
                    }
                }

                $em->persist($announcement);
                $em->flush();

                $this->addFlash('success', 'Announcement created successfully.');

                // Redirect back to the appropriate feed
                if ($announcement->getMission()) {
                    return $this->redirectToRoute('admin_announcements_mission', ['id' => $announcement->getMission()->getId()]);
                }
                return $this->redirectToRoute('admin_announcements_public');
            }
        }

        return $this->render('admin/announcements/form.html.twig', [
            'errors' => $errors,
            'missions' => $missions,
            'preselectedMissionId' => $preselectedMissionId,
        ]);
    }

    /**
     * View a single announcement.
     */
    #[Route('/{id}', name: 'show', requirements: ['id' => '\d+'])]
    public function show(Announcement $announcement): Response
    {
        return $this->render('admin/announcements/show.html.twig', [
            'announcement' => $announcement,
        ]);
    }

    /**
     * Edit an announcement.
     */
    #[Route('/{id}/edit', name: 'edit', requirements: ['id' => '\d+'])]
    public function edit(
        Announcement $announcement,
        Request $request,
        EntityManagerInterface $em,
        MissionRepository $missionRepository,
    ): Response {
        $errors = [];
        $missions = $missionRepository->findBy([], ['name' => 'ASC']);

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('edit_announcement', $request->getPayload()->getString('_token'))) {
                $this->addFlash('error', 'Invalid security token. Please try again.');
                return $this->redirectToRoute('admin_announcements_edit', ['id' => $announcement->getId()]);
            }

            $title = trim($request->getPayload()->getString('title'));
            $content = trim($request->getPayload()->getString('content'));
            $missionId = $request->getPayload()->getString('mission_id');
            $isPinned = (bool) $request->getPayload()->getString('is_pinned');

            if (empty($title)) $errors['title'] = 'Title is required.';
            if (empty($content)) $errors['content'] = 'Content is required.';

            if (empty($errors)) {
                $announcement->setTitle(htmlspecialchars($title, ENT_QUOTES));
                $announcement->setContent(htmlspecialchars($content, ENT_QUOTES));
                $announcement->setIsPinned($isPinned);

                if ($missionId && $missionId !== 'public') {
                    $mission = $missionRepository->find((int) $missionId);
                    $announcement->setMission($mission);
                } else {
                    $announcement->setMission(null);
                }

                $em->flush();

                $this->addFlash('success', 'Announcement updated successfully.');

                if ($announcement->getMission()) {
                    return $this->redirectToRoute('admin_announcements_mission', ['id' => $announcement->getMission()->getId()]);
                }
                return $this->redirectToRoute('admin_announcements_public');
            }
        }

        return $this->render('admin/announcements/form.html.twig', [
            'announcement' => $announcement,
            'errors' => $errors,
            'missions' => $missions,
            'preselectedMissionId' => $announcement->getMission() ? $announcement->getMission()->getId() : 'public',
        ]);
    }

    /**
     * Delete an announcement.
     */
    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Announcement $announcement, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete', $request->getPayload()->getString('_token'))) {
            $this->addFlash('error', 'Invalid security token.');
            return $this->redirectToRoute('admin_announcements_index');
        }

        $missionId = $announcement->getMission()?->getId();

        $em->remove($announcement);
        $em->flush();

        $this->addFlash('success', 'Announcement deleted successfully.');

        if ($missionId) {
            return $this->redirectToRoute('admin_announcements_mission', ['id' => $missionId]);
        }
        return $this->redirectToRoute('admin_announcements_public');
    }

    /**
     * Toggle pin status of an announcement.
     */
    #[Route('/{id}/toggle-pin', name: 'toggle_pin', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function togglePin(Announcement $announcement, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('toggle_pin', $request->getPayload()->getString('_token'))) {
            $this->addFlash('error', 'Invalid security token.');
            return $this->redirectToRoute('admin_announcements_index');
        }

        $announcement->setIsPinned(!$announcement->isPinned());
        $em->flush();

        $this->addFlash('success', $announcement->isPinned() ? 'Announcement pinned.' : 'Announcement unpinned.');

        if ($announcement->getMission()) {
            return $this->redirectToRoute('admin_announcements_mission', ['id' => $announcement->getMission()->getId()]);
        }
        return $this->redirectToRoute('admin_announcements_public');
    }
}
