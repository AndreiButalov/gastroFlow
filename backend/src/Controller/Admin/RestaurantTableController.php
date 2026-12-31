<?php

namespace App\Controller\Admin;

use App\Entity\RestaurantTable;
use App\Repository\RestaurantTableRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/tables')]
class RestaurantTableController extends AbstractController
{
    #[Route('', name: 'admin_tables', methods: ['GET'])]
    public function index(
        RestaurantTableRepository $tableRepository
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $tables = $tableRepository->findBy([], [
            'tableNumber' => 'ASC',
        ]);

        $totalCount = count($tables);
        $activeCount = count(array_filter(
            $tables,
            fn (RestaurantTable $table) => $table->isActive()
        ));
        $inactiveCount = $totalCount - $activeCount;

        return $this->render('admin/tables/index.html.twig', [
            'tables' => $tables,
            'totalCount' => $totalCount,
            'activeCount' => $activeCount,
            'inactiveCount' => $inactiveCount,
        ]);
    }

    #[Route('/new', name: 'admin_tables_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        RestaurantTableRepository $tableRepository
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $errors = [];
        $formData = [
            'tableNumber' => '',
            'seats' => '4',
            'isActive' => true,
        ];

        if ($request->isMethod('POST')) {
            $formData['tableNumber'] = trim(
                (string) $request->request->get('tableNumber', '')
            );
            $formData['seats'] = trim(
                (string) $request->request->get('seats', '')
            );
            $formData['isActive'] = $request->request->get('isActive') === '1';

            if (!$this->isCsrfTokenValid(
                'create_restaurant_table',
                (string) $request->request->get('_token')
            )) {
                $errors[] = 'Ungültige Anfrage. Bitte versuche es erneut.';
            }

            if ($formData['tableNumber'] === '') {
                $errors[] = 'Bitte gib eine Tischnummer ein.';
            } elseif (mb_strlen($formData['tableNumber']) > 20) {
                $errors[] = 'Die Tischnummer darf maximal 20 Zeichen lang sein.';
            } elseif ($tableRepository->findOneBy([
                'tableNumber' => $formData['tableNumber'],
            ])) {
                $errors[] = 'Diese Tischnummer existiert bereits.';
            }

            if (
                !ctype_digit($formData['seats'])
                || (int) $formData['seats'] < 1
            ) {
                $errors[] = 'Die Anzahl der Sitzplätze muss mindestens 1 sein.';
            }

            if (empty($errors)) {
                $table = new RestaurantTable();
                $table->setTableNumber($formData['tableNumber']);
                $table->setSeats((int) $formData['seats']);
                $table->setIsActive($formData['isActive']);
                // Automatische Position im Gastraum
                $existingTables = $tableRepository->findAll();
                $tableCount = count($existingTables);
                $column = $tableCount % 5;
                $row = intdiv($tableCount, 5);
                $table->setPositionX(5 + ($column * 18));
                $table->setPositionY(5 + ($row * 18));
                $entityManager->persist($table);
                $entityManager->flush();

                $this->addFlash('success', 'Der Tisch wurde erfolgreich erstellt.');

                return $this->redirectToRoute('admin_tables');
            }
        }

        return $this->render('admin/tables/new.html.twig', [
            'errors' => $errors,
            'formData' => $formData,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_tables_edit', methods: ['GET', 'POST'])]
    public function edit(
        int $id,
        Request $request,
        EntityManagerInterface $entityManager,
        RestaurantTableRepository $tableRepository
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $table = $tableRepository->find($id);

        if (!$table) {
            throw $this->createNotFoundException('Tisch nicht gefunden.');
        }

        $errors = [];
        $formData = [
            'tableNumber' => $table->getTableNumber(),
            'seats' => (string) $table->getSeats(),
            'isActive' => $table->isActive(),
        ];

        if ($request->isMethod('POST')) {
            $formData['tableNumber'] = trim(
                (string) $request->request->get('tableNumber', '')
            );
            $formData['seats'] = trim(
                (string) $request->request->get('seats', '')
            );
            $formData['isActive'] = $request->request->get('isActive') === '1';

            if (!$this->isCsrfTokenValid(
                'edit_restaurant_table_' . $id,
                (string) $request->request->get('_token')
            )) {
                $errors[] = 'Ungültige Anfrage. Bitte versuche es erneut.';
            }

            if ($formData['tableNumber'] === '') {
                $errors[] = 'Bitte gib eine Tischnummer ein.';
            } elseif (mb_strlen($formData['tableNumber']) > 20) {
                $errors[] = 'Die Tischnummer darf maximal 20 Zeichen lang sein.';
            } else {
                $existingTable = $tableRepository->findOneBy([
                    'tableNumber' => $formData['tableNumber'],
                ]);

                if ($existingTable && $existingTable->getId() !== $table->getId()) {
                    $errors[] = 'Diese Tischnummer existiert bereits.';
                }
            }

            if (
                !ctype_digit($formData['seats'])
                || (int) $formData['seats'] < 1
            ) {
                $errors[] = 'Die Anzahl der Sitzplätze muss mindestens 1 sein.';
            }

            if (empty($errors)) {
                $table->setTableNumber($formData['tableNumber']);
                $table->setSeats((int) $formData['seats']);
                $table->setIsActive($formData['isActive']);

                $entityManager->flush();

                $this->addFlash('success', 'Der Tisch wurde erfolgreich aktualisiert.');

                return $this->redirectToRoute('admin_tables');
            }
        }

        return $this->render('admin/tables/edit.html.twig', [
            'table' => $table,
            'errors' => $errors,
            'formData' => $formData,
        ]);
    }

    #[Route('/{id}/toggle-status', name: 'admin_tables_toggle_status', methods: ['POST'])]
    public function toggleStatus(
        int $id,
        Request $request,
        EntityManagerInterface $entityManager,
        RestaurantTableRepository $tableRepository
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $table = $tableRepository->find($id);

        if (!$table) {
            throw $this->createNotFoundException('Tisch nicht gefunden.');
        }

        if (!$this->isCsrfTokenValid(
            'toggle_restaurant_table_' . $id,
            (string) $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Ungültiger CSRF-Token.');
        }

        $table->setIsActive(!$table->isActive());

        $entityManager->flush();

        $this->addFlash(
            'success',
            $table->isActive()
                ? 'Der Tisch wurde aktiviert.'
                : 'Der Tisch wurde deaktiviert.'
        );

        return $this->redirectToRoute('admin_tables');
    }


    #[Route('/positions', name: 'admin_tables_save_positions', methods: ['POST'])]
    public function savePositions(
        Request $request,
        EntityManagerInterface $entityManager,
        RestaurantTableRepository $tableRepository
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if (!$this->isCsrfTokenValid(
            'save_table_positions',
            (string) $request->headers->get('X-CSRF-TOKEN')
        )) {
            return $this->json([
                'success' => false,
                'message' => 'Ungültiger CSRF-Token.',
            ], Response::HTTP_FORBIDDEN);
        }

        $data = json_decode($request->getContent(), true);

        if (!is_array($data) || !isset($data['positions']) || !is_array($data['positions'])) {
            return $this->json([
                'success' => false,
                'message' => 'Ungültige Positionsdaten.',
            ], Response::HTTP_BAD_REQUEST);
        }

        foreach ($data['positions'] as $position) {
            if (
                !isset($position['id'], $position['x'], $position['y'])
                || !is_numeric($position['id'])
                || !is_numeric($position['x'])
                || !is_numeric($position['y'])
            ) {
                return $this->json([
                    'success' => false,
                    'message' => 'Ungültige Tischposition.',
                ], Response::HTTP_BAD_REQUEST);
            }

            $x = (float) $position['x'];
            $y = (float) $position['y'];

            if ($x < 0 || $x > 100 || $y < 0 || $y > 100) {
                return $this->json([
                    'success' => false,
                    'message' => 'Die Tischposition liegt außerhalb des Gastraums.',
                ], Response::HTTP_BAD_REQUEST);
            }

            $table = $tableRepository->find((int) $position['id']);

            if (!$table) {
                return $this->json([
                    'success' => false,
                    'message' => 'Ein Tisch wurde nicht gefunden.',
                ], Response::HTTP_NOT_FOUND);
            }

            $table->setPositionX($x);
            $table->setPositionY($y);
        }

        $entityManager->flush();

        return $this->json([
            'success' => true,
            'message' => 'Die Tischpositionen wurden gespeichert.',
        ]);
    }

}
