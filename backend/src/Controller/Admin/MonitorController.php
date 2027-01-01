<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Monitor;
use App\Entity\Station;
use App\Repository\MonitorRepository;
use App\Repository\StationRepository;
use App\Service\MonitorTokenService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/monitors')]
class MonitorController extends AbstractController
{
    #[Route('', name: 'admin_monitors', methods: ['GET'])]
    public function index(
        MonitorRepository $monitorRepository,
        #[Autowire('%env(STATION_FRONTEND_URL)%')]
        string $stationFrontendUrl,
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $monitors = $monitorRepository->findBy([], [
            'name' => 'ASC',
        ]);

        $totalCount = count($monitors);

        $activeCount = count(array_filter(
            $monitors,
            static fn (Monitor $monitor): bool => $monitor->isActive()
        ));

        return $this->render('admin/monitors/index.html.twig', [
            'monitors' => $monitors,
            'totalCount' => $totalCount,
            'activeCount' => $activeCount,
            'inactiveCount' => $totalCount - $activeCount,
            'stationFrontendUrl' => rtrim($stationFrontendUrl, '/'),
        ]);
    }

    #[Route('/new', name: 'admin_monitors_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        StationRepository $stationRepository,
        MonitorTokenService $monitorTokenService,
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $errors = [];

        $stations = $stationRepository->findBy(
            ['isActive' => true],
            ['name' => 'ASC']
        );

        $formData = [
            'name' => '',
            'stationId' => '',
        ];

        if ($request->isMethod('POST')) {
            $formData['name'] = trim((string) $request->request->get('name'));
            $formData['stationId'] = (string) $request->request->get('stationId');

            if (!$this->isCsrfTokenValid(
                'create_monitor',
                (string) $request->request->get('_token')
            )) {
                $errors[] = 'Ungültiges Formular-Token.';
            }

            if ($formData['name'] === '') {
                $errors[] = 'Bitte gib einen Monitor-Namen ein.';
            } elseif (mb_strlen($formData['name']) > 100) {
                $errors[] = 'Der Monitor-Name darf maximal 100 Zeichen lang sein.';
            }

            $station = $formData['stationId'] !== ''
                ? $stationRepository->find((int) $formData['stationId'])
                : null;

            if (!$station instanceof Station || !$station->isActive()) {
                $errors[] = 'Bitte wähle eine gültige aktive Station aus.';
            }

            if ($errors === []) {
                $plainToken = $monitorTokenService->generateToken();

                $monitor = new Monitor();
                $monitor->setName($formData['name']);
                $monitor->setStation($station);
                $monitor->setTokenHash(
                    $monitorTokenService->hashToken($plainToken)
                );
                $monitor->setIsActive(true);

                $entityManager->persist($monitor);
                $entityManager->flush();

                $this->addFlash('monitor_token', $plainToken);
                $this->addFlash('success', 'Der Monitor wurde erfolgreich erstellt.');

                return $this->redirectToRoute('admin_monitors');
            }
        }

        return $this->render('admin/monitors/new.html.twig', [
            'errors' => $errors,
            'formData' => $formData,
            'stations' => $stations,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_monitors_edit', methods: ['GET', 'POST'])]
    public function edit(
        int $id,
        Request $request,
        MonitorRepository $monitorRepository,
        StationRepository $stationRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $monitor = $monitorRepository->find($id);

        if (!$monitor instanceof Monitor) {
            throw $this->createNotFoundException('Monitor nicht gefunden.');
        }

        $errors = [];

        $stations = $stationRepository->findBy(
            ['isActive' => true],
            ['name' => 'ASC']
        );

        $formData = [
            'name' => $monitor->getName(),
            'stationId' => (string) $monitor->getStation()->getId(),
        ];

        if ($request->isMethod('POST')) {
            $formData['name'] = trim((string) $request->request->get('name'));
            $formData['stationId'] = (string) $request->request->get('stationId');

            if (!$this->isCsrfTokenValid(
                'edit_monitor_' . $monitor->getId(),
                (string) $request->request->get('_token')
            )) {
                $errors[] = 'Ungültiges Formular-Token.';
            }

            if ($formData['name'] === '') {
                $errors[] = 'Bitte gib einen Monitor-Namen ein.';
            } elseif (mb_strlen($formData['name']) > 100) {
                $errors[] = 'Der Monitor-Name darf maximal 100 Zeichen lang sein.';
            }

            $station = $formData['stationId'] !== ''
                ? $stationRepository->find((int) $formData['stationId'])
                : null;

            if (!$station instanceof Station || !$station->isActive()) {
                $errors[] = 'Bitte wähle eine gültige aktive Station aus.';
            }

            if ($errors === []) {
                $monitor->setName($formData['name']);
                $monitor->setStation($station);

                $entityManager->flush();

                $this->addFlash('success', 'Der Monitor wurde erfolgreich aktualisiert.');

                return $this->redirectToRoute('admin_monitors');
            }
        }

        return $this->render('admin/monitors/edit.html.twig', [
            'monitor' => $monitor,
            'errors' => $errors,
            'formData' => $formData,
            'stations' => $stations,
        ]);
    }

    #[Route('/{id}/toggle-status', name: 'admin_monitors_toggle_status', methods: ['POST'])]
    public function toggleStatus(
        int $id,
        Request $request,
        MonitorRepository $monitorRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $monitor = $monitorRepository->find($id);

        if (!$monitor instanceof Monitor) {
            throw $this->createNotFoundException('Monitor nicht gefunden.');
        }

        if (!$this->isCsrfTokenValid(
            'toggle_monitor_' . $monitor->getId(),
            (string) $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Ungültiges CSRF-Token.');
        }

        $monitor->setIsActive(!$monitor->isActive());

        $entityManager->flush();

        $this->addFlash(
            'success',
            $monitor->isActive()
                ? 'Der Monitor wurde aktiviert.'
                : 'Der Monitor wurde deaktiviert.'
        );

        return $this->redirectToRoute('admin_monitors');
    }

    #[Route('/{id}/delete', name: 'admin_monitors_delete', methods: ['POST'])]
    public function delete(
        int $id,
        Request $request,
        MonitorRepository $monitorRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $monitor = $monitorRepository->find($id);

        if (!$monitor instanceof Monitor) {
            throw $this->createNotFoundException('Monitor nicht gefunden.');
        }

        if (!$this->isCsrfTokenValid(
            'delete_monitor_' . $monitor->getId(),
            (string) $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Ungültiges CSRF-Token.');
        }

        $monitorName = $monitor->getName();

        $entityManager->remove($monitor);
        $entityManager->flush();

        $this->addFlash(
            'success',
            sprintf('Der Monitor "%s" wurde gelöscht.', $monitorName)
        );

        return $this->redirectToRoute('admin_monitors');
    }
}