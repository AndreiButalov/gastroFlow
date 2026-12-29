<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api', name: 'api_')]
class ProductController extends AbstractController
{
    public function __construct(
        private readonly ProductRepository $productRepository,
        private readonly CategoryRepository $categoryRepository,
    ) {
    }

    /**
     * Returns all available products.
     */
    #[Route('/products', name: 'products', methods: ['GET'])]
    public function products(): JsonResponse
    {
        $products = $this->productRepository->findAvailableOrdered();

        $data = [];

        foreach ($products as $product) {
            $category = $product->getCategory();
            $station = $product->getStation();

            $data[] = [
                'id' => $product->getId(),
                'name' => $product->getName(),
                'description' => $product->getDescription(),
                'price' => $product->getPrice(),
                'imagePath' => $product->getImagePath(),
                'sortOrder' => $product->getSortOrder(),
                'category' => [
                    'id' => $category->getId(),
                    'name' => $category->getName(),
                ],
                'station' => [
                    'id' => $station?->getId(),
                    'name' => $station?->getName(),
                    'code' => $station?->getCode(),
                ],
            ];
        }

        return $this->json([
            'success' => true,
            'count' => count($data),
            'products' => $data,
        ]);
    }

    /**
     * Returns all active categories.
     */
    #[Route('/categories', name: 'categories', methods: ['GET'])]
    public function categories(): JsonResponse
    {
        $categories = $this->categoryRepository->findActiveOrdered();

        $data = [];

        foreach ($categories as $category) {
            $data[] = [
                'id' => $category->getId(),
                'name' => $category->getName(),
                'description' => $category->getDescription(),
                'sortOrder' => $category->getSortOrder(),
            ];
        }

        return $this->json([
            'success' => true,
            'count' => count($data),
            'categories' => $data,
        ]);
    }
}
