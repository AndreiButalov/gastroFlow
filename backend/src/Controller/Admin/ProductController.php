<?php

namespace App\Controller\Admin;

use App\Entity\Product;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use App\Repository\StationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ProductController extends AbstractController
{
    #[Route('/admin/products', name: 'admin_products', methods: ['GET'])]
    public function index(ProductRepository $productRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $products = $productRepository->findBy([], [
            'sortOrder' => 'ASC',
            'name' => 'ASC',
        ]);

        $activeCount = 0;
        $inactiveCount = 0;

        foreach ($products as $product) {
            if ($product->isAvailable()) {
                $activeCount++;
            } else {
                $inactiveCount++;
            }
        }

        return $this->render('admin/products/index.html.twig', [
            'products' => $products,
            'totalCount' => count($products),
            'activeCount' => $activeCount,
            'inactiveCount' => $inactiveCount,
        ]);
    }

    #[Route('/admin/products/new', name: 'admin_products_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        CategoryRepository $categoryRepository,
        StationRepository $stationRepository
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $errors = [];
        $categories = $categoryRepository->findActiveOrdered();
        $stations = $stationRepository->findBy(['isActive' => true], ['name' => 'ASC']);

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('create_product', $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Ungültiger CSRF-Token.');
            }

            $name = trim((string) $request->request->get('name'));
            $description = trim((string) $request->request->get('description'));
            $price = str_replace(',', '.', trim((string) $request->request->get('price')));
            $sortOrder = filter_var($request->request->get('sortOrder'), FILTER_VALIDATE_INT);
            $categoryId = filter_var($request->request->get('category'), FILTER_VALIDATE_INT);
            $stationId = filter_var($request->request->get('station'), FILTER_VALIDATE_INT);

            $category = $categoryId ? $categoryRepository->findActiveById($categoryId) : null;
            $station = $stationId ? $stationRepository->findOneBy([
                'id' => $stationId,
                'isActive' => true,
            ]) : null;

            if ($name === '') {
                $errors[] = 'Bitte gib einen Produktnamen ein.';
            }

            if (!is_numeric($price) || (float) $price < 0) {
                $errors[] = 'Bitte gib einen gültigen Preis ein.';
            }

            if (!$category) {
                $errors[] = 'Bitte wähle eine aktive Kategorie aus.';
            }

            if (!$station) {
                $errors[] = 'Bitte wähle eine aktive Station aus.';
            }

            if ($sortOrder === false || $sortOrder < 0) {
                $errors[] = 'Die Sortierung muss eine positive ganze Zahl sein.';
            }

            if (empty($errors)) {
                $product = new Product();
                $product->setName($name);
                $product->setDescription($description !== '' ? $description : null);
                $product->setPrice(number_format((float) $price, 2, '.', ''));
                $product->setSortOrder($sortOrder);
                $product->setCategory($category);
                $product->setStation($station);
                $product->setIsAvailable($request->request->getBoolean('isAvailable'));

                $entityManager->persist($product);
                $entityManager->flush();

                $this->addFlash('success', 'Das Produkt wurde erfolgreich angelegt.');

                return $this->redirectToRoute('admin_products');
            }
        }

        return $this->render('admin/products/new.html.twig', [
            'categories' => $categories,
            'stations' => $stations,
            'errors' => $errors,
            'formData' => [
                'name' => $request->request->get('name', ''),
                'description' => $request->request->get('description', ''),
                'price' => $request->request->get('price', ''),
                'sortOrder' => $request->request->get('sortOrder', '0'),
                'category' => $request->request->get('category', ''),
                'station' => $request->request->get('station', ''),
                'isAvailable' => $request->isMethod('POST')
                    ? $request->request->getBoolean('isAvailable')
                    : true,
            ],
        ]);
    }

    #[Route('/admin/products/{id}/edit', name: 'admin_products_edit', methods: ['GET', 'POST'])]
    public function edit(
        int $id,
        Request $request,
        ProductRepository $productRepository,
        CategoryRepository $categoryRepository,
        StationRepository $stationRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $product = $productRepository->find($id);

        if (!$product) {
            throw $this->createNotFoundException('Produkt nicht gefunden.');
        }

        $categories = $categoryRepository->findActiveOrdered();
        $stations = $stationRepository->findBy(['isActive' => true], ['name' => 'ASC']);

        if ($product->getCategory() && !in_array($product->getCategory(), $categories, true)) {
            $categories[] = $product->getCategory();
        }

        if ($product->getStation() && !in_array($product->getStation(), $stations, true)) {
            $stations[] = $product->getStation();
        }

        $errors = [];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('edit_product_' . $id, $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Ungültiger CSRF-Token.');
            }

            $name = trim((string) $request->request->get('name'));
            $description = trim((string) $request->request->get('description'));
            $price = str_replace(',', '.', trim((string) $request->request->get('price')));
            $sortOrder = filter_var($request->request->get('sortOrder'), FILTER_VALIDATE_INT);
            $categoryId = filter_var($request->request->get('category'), FILTER_VALIDATE_INT);
            $stationId = filter_var($request->request->get('station'), FILTER_VALIDATE_INT);

            $category = $categoryId ? $categoryRepository->find($categoryId) : null;
            $station = $stationId ? $stationRepository->find($stationId) : null;

            if ($name === '') {
                $errors[] = 'Bitte gib einen Produktnamen ein.';
            }

            if (!is_numeric($price) || (float) $price < 0) {
                $errors[] = 'Bitte gib einen gültigen Preis ein.';
            }

            if (!$category || !$category->isActive()) {
                $errors[] = 'Bitte wähle eine aktive Kategorie aus.';
            }

            if (!$station || !$station->isActive()) {
                $errors[] = 'Bitte wähle eine aktive Station aus.';
            }

            if ($sortOrder === false || $sortOrder < 0) {
                $errors[] = 'Die Sortierung muss eine positive ganze Zahl sein.';
            }

            if (empty($errors)) {
                $product->setName($name);
                $product->setDescription($description !== '' ? $description : null);
                $product->setPrice(number_format((float) $price, 2, '.', ''));
                $product->setSortOrder($sortOrder);
                $product->setCategory($category);
                $product->setStation($station);
                $product->setIsAvailable($request->request->getBoolean('isAvailable'));

                $entityManager->flush();

                $this->addFlash('success', 'Das Produkt wurde erfolgreich aktualisiert.');

                return $this->redirectToRoute('admin_products');
            }
        }

        return $this->render('admin/products/edit.html.twig', [
            'product' => $product,
            'categories' => $categories,
            'stations' => $stations,
            'errors' => $errors,
            'formData' => [
                'name' => $request->request->get('name', $product->getName()),
                'description' => $request->request->get('description', $product->getDescription()),
                'price' => $request->request->get('price', $product->getPrice()),
                'sortOrder' => $request->request->get('sortOrder', (string) $product->getSortOrder()),
                'category' => $request->request->get('category', (string) $product->getCategory()?->getId()),
                'station' => $request->request->get('station', (string) $product->getStation()?->getId()),
                'isAvailable' => $request->isMethod('POST')
                    ? $request->request->getBoolean('isAvailable')
                    : $product->isAvailable(),
            ],
        ]);
    }

    #[Route('/admin/products/{id}/toggle-status', name: 'admin_products_toggle_status', methods: ['POST'])]
    public function toggleStatus(
        int $id,
        Request $request,
        ProductRepository $productRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $product = $productRepository->find($id);

        if (!$product) {
            throw $this->createNotFoundException('Produkt nicht gefunden.');
        }

        if (!$this->isCsrfTokenValid('toggle_product_' . $id, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Ungültiger CSRF-Token.');
        }

        $product->setIsAvailable(!$product->isAvailable());

        $entityManager->flush();

        $this->addFlash(
            'success',
            $product->isAvailable()
                ? 'Das Produkt wurde aktiviert.'
                : 'Das Produkt wurde deaktiviert.'
        );

        return $this->redirectToRoute('admin_products');
    }
}
