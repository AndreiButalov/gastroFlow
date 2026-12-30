<?php

namespace App\Controller\Admin;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class CategoryController extends AbstractController
{
    #[Route('/admin/categories', name: 'admin_categories', methods: ['GET'])]
    public function index(CategoryRepository $categoryRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $categories = $categoryRepository->findBy([], [
            'sortOrder' => 'ASC',
            'name' => 'ASC',
        ]);

        $activeCount = 0;
        $inactiveCount = 0;

        foreach ($categories as $category) {
            if ($category->isActive()) {
                $activeCount++;
            } else {
                $inactiveCount++;
            }
        }

        return $this->render('admin/categories/index.html.twig', [
            'categories' => $categories,
            'totalCount' => count($categories),
            'activeCount' => $activeCount,
            'inactiveCount' => $inactiveCount,
        ]);
    }

    #[Route('/admin/categories/new', name: 'admin_categories_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $errors = [];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid(
                'create_category',
                $request->request->get('_token')
            )) {
                throw $this->createAccessDeniedException('Ungültiger CSRF-Token.');
            }

            $name = trim((string) $request->request->get('name'));
            $description = trim((string) $request->request->get('description'));
            $sortOrder = filter_var(
                $request->request->get('sortOrder'),
                FILTER_VALIDATE_INT
            );

            if ($name === '') {
                $errors[] = 'Bitte gib einen Kategorienamen ein.';
            } elseif (mb_strlen($name) > 100) {
                $errors[] = 'Der Kategoriename darf maximal 100 Zeichen lang sein.';
            }

            if ($sortOrder === false || $sortOrder < 0) {
                $errors[] = 'Die Sortierung muss eine positive ganze Zahl sein.';
            }

            if (empty($errors)) {
                $category = new Category();
                $category->setName($name);
                $category->setDescription(
                    $description !== '' ? $description : null
                );
                $category->setSortOrder($sortOrder);
                $category->setIsActive(
                    $request->request->getBoolean('isActive')
                );

                $entityManager->persist($category);
                $entityManager->flush();

                $this->addFlash(
                    'success',
                    'Die Kategorie wurde erfolgreich angelegt.'
                );

                return $this->redirectToRoute('admin_categories');
            }
        }

        return $this->render('admin/categories/new.html.twig', [
            'errors' => $errors,
            'formData' => [
                'name' => $request->request->get('name', ''),
                'description' => $request->request->get('description', ''),
                'sortOrder' => $request->request->get('sortOrder', '0'),
                'isActive' => $request->isMethod('POST')
                    ? $request->request->getBoolean('isActive')
                    : true,
            ],
        ]);
    }

    #[Route(
        '/admin/categories/{id}/edit',
        name: 'admin_categories_edit',
        methods: ['GET', 'POST']
    )]
    public function edit(
        int $id,
        Request $request,
        CategoryRepository $categoryRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $category = $categoryRepository->find($id);

        if (!$category) {
            throw $this->createNotFoundException('Kategorie nicht gefunden.');
        }

        $errors = [];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid(
                'edit_category_' . $id,
                $request->request->get('_token')
            )) {
                throw $this->createAccessDeniedException('Ungültiger CSRF-Token.');
            }

            $name = trim((string) $request->request->get('name'));
            $description = trim((string) $request->request->get('description'));
            $sortOrder = filter_var(
                $request->request->get('sortOrder'),
                FILTER_VALIDATE_INT
            );

            if ($name === '') {
                $errors[] = 'Bitte gib einen Kategorienamen ein.';
            } elseif (mb_strlen($name) > 100) {
                $errors[] = 'Der Kategoriename darf maximal 100 Zeichen lang sein.';
            }

            if ($sortOrder === false || $sortOrder < 0) {
                $errors[] = 'Die Sortierung muss eine positive ganze Zahl sein.';
            }

            if (empty($errors)) {
                $category->setName($name);
                $category->setDescription(
                    $description !== '' ? $description : null
                );
                $category->setSortOrder($sortOrder);
                $category->setIsActive(
                    $request->request->getBoolean('isActive')
                );

                $entityManager->flush();

                $this->addFlash(
                    'success',
                    'Die Kategorie wurde erfolgreich aktualisiert.'
                );

                return $this->redirectToRoute('admin_categories');
            }
        }

        return $this->render('admin/categories/edit.html.twig', [
            'category' => $category,
            'errors' => $errors,
            'formData' => [
                'name' => $request->request->get('name', $category->getName()),
                'description' => $request->request->get(
                    'description',
                    $category->getDescription()
                ),
                'sortOrder' => $request->request->get(
                    'sortOrder',
                    (string) $category->getSortOrder()
                ),
                'isActive' => $request->isMethod('POST')
                    ? $request->request->getBoolean('isActive')
                    : $category->isActive(),
            ],
        ]);
    }

    #[Route(
        '/admin/categories/{id}/toggle-status',
        name: 'admin_categories_toggle_status',
        methods: ['POST']
    )]
    public function toggleStatus(
        int $id,
        Request $request,
        CategoryRepository $categoryRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $category = $categoryRepository->find($id);

        if (!$category) {
            throw $this->createNotFoundException('Kategorie nicht gefunden.');
        }

        if (!$this->isCsrfTokenValid(
            'toggle_category_' . $id,
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Ungültiger CSRF-Token.');
        }

        $category->setIsActive(!$category->isActive());

        $entityManager->flush();

        $this->addFlash(
            'success',
            $category->isActive()
                ? 'Die Kategorie wurde aktiviert.'
                : 'Die Kategorie wurde deaktiviert.'
        );

        return $this->redirectToRoute('admin_categories');
    }
}
