<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\User;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use App\Repository\RestaurantTableRepository;
use App\Service\OrderService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/tables', name: 'api_tables_')]
class TableOrderController extends AbstractController
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly OrderRepository $orderRepository,
        private readonly ProductRepository $productRepository,
        private readonly RestaurantTableRepository $tableRepository,
    ) {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $tables = $this->tableRepository->findActiveOrdered();

        $result = [];

        foreach ($tables as $table) {
            $result[] = [
                'id' => $table->getId(),
                'tableNumber' => $table->getTableNumber(),
                'seats' => $table->getSeats(),
                'isActive' => $table->isActive(),
                'positionX' => $table->getPositionX(),
                'positionY' => $table->getPositionY(),
            ];
        }

        return $this->json([
            'success' => true,
            'count' => count($result),
            'tables' => $result,
        ]);
    }


    #[Route('/{tableNumber}/orders', name: 'orders', methods: ['GET'])]
    public function getOrders(string $tableNumber): JsonResponse
    {
        $table = $this->tableRepository->findOneBy([
            'tableNumber' => $tableNumber,
        ]);

        if ($table === null || !$table->isActive()) {
            return $this->json([
                'success' => false,
                'message' => 'Table not found or inactive.',
            ], 404);
        }

        $orders = $this->orderRepository->findOpenOrdersByTable(
            $table->getId()
        );

        $result = [];

        foreach ($orders as $order) {
            $result[] = [
                'id' => $order->getId(),
                'orderNumber' => $order->getOrderNumber(),
                'status' => $order->getStatus(),
                'createdAt' => $order->getCreatedAt()->format(
                    \DateTimeInterface::ATOM
                ),
                'note' => $order->getNote(),
                'items' => array_map(
                    fn (OrderItem $item): array =>
                        $this->serializeOrderItem($item),
                    $order->getOrderItems()->toArray()
                ),
            ];
        }

        return $this->json([
            'success' => true,
            'table' => [
                'id' => $table->getId(),
                'tableNumber' => $table->getTableNumber(),
                'seats' => $table->getSeats(),
            ],
            'count' => count($result),
            'orders' => $result,
        ]);
    }


    #[Route('/{tableNumber}/add-items', name: 'add_items', methods: ['POST'])]
    public function addItems(
        string $tableNumber,
        Request $request
    ): JsonResponse {
        $waiter = $this->getUser();

        if (!$waiter instanceof User) {
            return $this->json([
                'success' => false,
                'message' => 'Authentication required.',
            ], 401);
        }

        try {
            $data = $request->toArray();
        } catch (\JsonException) {
            return $this->json([
                'success' => false,
                'message' => 'Invalid JSON body.',
            ], 400);
        }

        $productId = $data['productId'] ?? null;
        $quantity = $data['quantity'] ?? 1;
        $note = $data['note'] ?? null;

        if (!is_int($productId) || $productId < 1) {
            return $this->json([
                'success' => false,
                'message' => 'A valid productId is required.',
            ], 400);
        }

        if (!is_int($quantity) || $quantity < 1) {
            return $this->json([
                'success' => false,
                'message' => 'Quantity must be a positive integer.',
            ], 400);
        }

        if ($note !== null && !is_string($note)) {
            return $this->json([
                'success' => false,
                'message' => 'Note must be a string or null.',
            ], 400);
        }

        $table = $this->tableRepository->findOneBy([
            'tableNumber' => $tableNumber,
        ]);

        if ($table === null || !$table->isActive()) {
            return $this->json([
                'success' => false,
                'message' => 'Table not found or inactive.',
            ], 404);
        }

        $product = $this->productRepository->findAvailableById($productId);

        if ($product === null) {
            return $this->json([
                'success' => false,
                'message' => 'Product not found or unavailable.',
            ], 404);
        }

        try {
            $openOrders = $this->orderRepository
                ->findOpenOrdersByTable($table->getId());

            if ($openOrders !== []) {
                $order = $openOrders[array_key_last($openOrders)];
            } else {
                $order = $this->orderService->createOrder(
                    $table,
                    $waiter
                );
            }

            $orderItem = $this->orderService->addProductToOrder(
                $order,
                $product,
                $quantity,
                $note
            );
        } catch (\InvalidArgumentException $exception) {
            return $this->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 400);
        }

        return $this->json([
            'success' => true,
            'message' => 'Product added to table order successfully.',
            'order' => $this->serializeOrder($order),
            'item' => $this->serializeOrderItem($orderItem),
        ], 201);
    }

    private function serializeOrder(Order $order): array
    {
        $table = $order->getRestaurantTable();
        $waiter = $order->getWaiter();

        return [
            'id' => $order->getId(),
            'orderNumber' => $order->getOrderNumber(),
            'status' => $order->getStatus(),
            'createdAt' => $order->getCreatedAt()->format(
                \DateTimeInterface::ATOM
            ),
            'table' => [
                'id' => $table->getId(),
                'number' => $table->getTableNumber(),
            ],
            'waiter' => [
                'id' => $waiter->getId(),
                'firstName' => $waiter->getFirstName(),
                'lastName' => $waiter->getLastName(),
            ],
        ];
    }

    private function serializeOrderItem(OrderItem $item): array
    {
        $product = $item->getProduct();
        $station = $item->getStation();

        return [
            'id' => $item->getId(),
            'productId' => $product->getId(),
            'productName' => $product->getName(),
            'quantity' => $item->getQuantity(),
            'unitPrice' => $item->getUnitPrice(),
            'status' => $item->getStatus(),
            'note' => $item->getNote(),
            'station' => [
                'id' => $station->getId(),
                'name' => $station->getName(),
                'code' => $station->getCode(),
            ],
        ];
    }
}
