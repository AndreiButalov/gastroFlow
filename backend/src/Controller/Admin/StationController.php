<?php

namespace App\Controller\Admin;

use App\Entity\Station;
use App\Repository\StationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/stations')]
class StationController extends AbstractController
{
    #[Route('', name: 'admin_stations', methods: ['GET'])]
    public function index(StationRepository $stationRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $stations = $stationRepository->findBy([], [
            'name' => 'ASC',
        ]);

        $totalCount = count($stations);
        $activeCount = count(array_filter(
            $stations,
            fn (Station $station) => $station->isActive()
        ));

        return $this->render('admin/stations/index.html.twig', [
            'stations' => $stations,
            'totalCount' => $totalCount,
            'activeCount' => $activeCount,
            'inactiveCount' => $totalCount - $activeCount,
        ]);
    }

    #[Route('/new', name: 'admin_stations_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        StationRepository $stationRepository
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $errors = [];

        $formData = [
            'name' => '',
            'code' => '',
            'isActive' => true,
        ];

        if ($request->isMethod('POST')) {
            $formData['name'] = trim((string) $request->request->get('name'));
            $formData['code'] = strtolower(trim((string) $request->request->get('code')));
            $formData['isActive'] = $request->request->getBoolean('isActive');

            if (!$this->isCsrfTokenValid(
                'create_station',
                (string) $request->request->get('_token')
            )) {
                $errors[] = 'Ungültiges Formular-Token.';
            }

            if ($formData['name'] === '') {
                $errors[] = 'Bitte gib einen Stationsnamen ein.';
            } elseif (mb_strlen($formData['name']) > 100) {
                $errors[] = 'Der Stationsname darf maximal 100 Zeichen lang sein.';
            }

            if ($formData['code'] === '') {
                $errors[] = 'Bitte gib einen Stationscode ein.';
            } elseif (!preg_match('/^[a-z0-9_-]+$/', $formData['code'])) {
                $errors[] = 'Der Stationscode darf nur Kleinbuchstaben, Zahlen, Bindestriche und Unterstriche enthalten.';
            } elseif (mb_strlen($formData['code']) > 50) {
                $errors[] = 'Der Stationscode darf maximal 50 Zeichen lang sein.';
            }

            if ($formData['code'] !== '' && $stationRepository->findOneBy([
                'code' => $formData['code'],
            ])) {
                $errors[] = 'Dieser Stationscode ist bereits vergeben.';
            }

            if ($errors === []) {
                $station = new Station();
                $station->setName($formData['name']);
                $station->setCode($formData['code']);
                $station->setIsActive($formData['isActive']);

                $entityManager->persist($station);
                $entityManager->flush();

                $this->addFlash('success', 'Die Station wurde erfolgreich erstellt.');

                return $this->redirectToRoute('admin_stations');
            }
        }

        return $this->render('admin/stations/new.html.twig', [
            'errors' => $errors,
            'formData' => $formData,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_stations_edit', methods: ['GET', 'POST'])]
    public function edit(
        int $id,
        Request $request,
        StationRepository $stationRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $station = $stationRepository->find($id);

        if (!$station) {
            throw $this->createNotFoundException('Station nicht gefunden.');
        }

        $errors = [];

        $formData = [
            'name' => $station->getName(),
            'code' => $station->getCode(),
            'isActive' => $station->isActive(),
        ];

        if ($request->isMethod('POST')) {
            $formData['name'] = trim((string) $request->request->get('name'));
            $formData['code'] = strtolower(trim((string) $request->request->get('code')));
            $formData['isActive'] = $request->request->getBoolean('isActive');

            if (!$this->isCsrfTokenValid(
                'edit_station_' . $station->getId(),
                (string) $request->request->get('_token')
            )) {
                $errors[] = 'Ungültiges Formular-Token.';
            }

            if ($formData['name'] === '') {
                $errors[] = 'Bitte gib einen Stationsnamen ein.';
            } elseif (mb_strlen($formData['name']) > 100) {
                $errors[] = 'Der Stationsname darf maximal 100 Zeichen lang sein.';
            }

            if ($formData['code'] === '') {
                $errors[] = 'Bitte gib einen Stationscode ein.';
            } elseif (!preg_match('/^[a-z0-9_-]+$/', $formData['code'])) {
                $errors[] = 'Der Stationscode darf nur Kleinbuchstaben, Zahlen, Bindestriche und Unterstriche enthalten.';
            } elseif (mb_strlen($formData['code']) > 50) {
                $errors[] = 'Der Stationscode darf maximal 50 Zeichen lang sein.';
            }

            $existingStation = $stationRepository->findOneBy([
                'code' => $formData['code'],
            ]);

            if (
                $existingStation !== null
                && $existingStation->getId() !== $station->getId()
            ) {
                $errors[] = 'Dieser Stationscode ist bereits vergeben.';
            }

            if ($errors === []) {
                $station->setName($formData['name']);
                $station->setCode($formData['code']);
                $station->setIsActive($formData['isActive']);

                $entityManager->flush();

                $this->addFlash('success', 'Die Station wurde erfolgreich aktualisiert.');

                return $this->redirectToRoute('admin_stations');
            }
        }

        return $this->render('admin/stations/edit.html.twig', [
            'station' => $station,
            'errors' => $errors,
            'formData' => $formData,
        ]);
    }

    #[Route('/{id}/toggle-status', name: 'admin_stations_toggle_status', methods: ['POST'])]
    public function toggleStatus(
        int $id,
        Request $request,
        StationRepository $stationRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $station = $stationRepository->find($id);

        if (!$station) {
            throw $this->createNotFoundException('Station nicht gefunden.');
        }

        if (!$this->isCsrfTokenValid(
            'toggle_station_' . $station->getId(),
            (string) $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Ungültiges CSRF-Token.');
        }

        $station->setIsActive(!$station->isActive());

        $entityManager->flush();

        $this->addFlash(
            'success',
            $station->isActive()
                ? 'Die Station wurde aktiviert.'
                : 'Die Station wurde deaktiviert.'
        );

        return $this->redirectToRoute('admin_stations');
    }
}
