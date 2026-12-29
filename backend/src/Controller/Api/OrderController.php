<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\Order;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use App\Repository\RestaurantTableRepository;
use App\Repository\UserRepository;
use App\Service\OrderService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;

#[Route('/api/orders', name: 'api_orders_')]
class OrderController extends AbstractController
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly OrderRepository $orderRepository,
        private readonly ProductRepository $productRepository,
        private readonly RestaurantTableRepository $tableRepository,
        private readonly UserRepository $userRepository,
    ) {
    }

    /**
     * Returns all orders, optionally filtered by status.
     */
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $status = $request->query->get('status');

        if ($status !== null && !is_string($status)) {
            return $this->json([
                'success' => false,
                'message' => 'Invalid status parameter.',
            ], Response::HTTP_BAD_REQUEST);
        }

        $status = $status !== null ? trim($status) : null;

        if ($status === '') {
            $status = null;
        }

        $orders = $this->orderRepository->findAllWithItems($status);

        return $this->json([
            'success' => true,
            'count' => count($orders),
            'orders' => array_map(
                fn (Order $order): array => $this->serializeOrder($order),
                $orders
            ),
        ]);
}

    /**
     * Creates a new order.
     */
    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        try {
            $data = $request->toArray();
        } catch (\Throwable) {
            return $this->json([
                'success' => false,
                'message' => 'Invalid JSON request.',
            ], Response::HTTP_BAD_REQUEST);
        }

        $tableId = $data['tableId'] ?? null;
        $waiterId = $data['waiterId'] ?? null;
        $note = $data['note'] ?? null;

        if (
            !is_numeric($tableId)
            || !is_numeric($waiterId)
            || ($note !== null && !is_string($note))
        ) {
            return $this->json([
                'success' => false,
                'message' => 'tableId and waiterId are required.',
            ], Response::HTTP_BAD_REQUEST);
        }

        $table = $this->tableRepository->find((int) $tableId);
        $waiter = $this->userRepository->find((int) $waiterId);

        if ($table === null || !$table->isActive()) {
            return $this->json([
                'success' => false,
                'message' => 'Restaurant table not found or inactive.',
            ], Response::HTTP_NOT_FOUND);
        }

        if ($waiter === null || !$waiter->isActive()) {
            return $this->json([
                'success' => false,
                'message' => 'Waiter not found or inactive.',
            ], Response::HTTP_NOT_FOUND);
        }

        $order = $this->orderService->createOrder(
            $table,
            $waiter,
            $note,
        );

        return $this->json([
            'success' => true,
            'message' => 'Order created successfully.',
            'order' => $this->serializeOrder($order),
        ], Response::HTTP_CREATED);
    }

    /**
     * Adds a product to an existing order.
     */
    #[Route('/{id}/items', name: 'add_item', methods: ['POST'])]
    public function addItem(int $id, Request $request): JsonResponse
    {
        try {
            $data = $request->toArray();
        } catch (\Throwable) {
            return $this->json([
                'success' => false,
                'message' => 'Invalid JSON request.',
            ], Response::HTTP_BAD_REQUEST);
        }

        $productId = $data['productId'] ?? null;
        $quantity = $data['quantity'] ?? 1;
        $note = $data['note'] ?? null;

        if (
            !is_numeric($productId)
            || !is_numeric($quantity)
            || (int) $quantity < 1
            || (int) $quantity != $quantity
            || ($note !== null && !is_string($note))
        ) {
            return $this->json([
                'success' => false,
                'message' => 'Invalid productId, quantity or note.',
            ], Response::HTTP_BAD_REQUEST);
        }

        $order = $this->orderRepository->findWithItems($id);

        if ($order === null) {
            return $this->json([
                'success' => false,
                'message' => 'Order not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        if ($order->getStatus() !== 'open') {
            return $this->json([
                'success' => false,
                'message' => 'This order is no longer open.',
            ], Response::HTTP_CONFLICT);
        }

        $product = $this->productRepository->findAvailableById(
            (int) $productId
        );

        if ($product === null) {
            return $this->json([
                'success' => false,
                'message' => 'Product not found or unavailable.',
            ], Response::HTTP_NOT_FOUND);
        }

        try {
            $orderItem = $this->orderService->addProductToOrder(
                $order,
                $product,
                (int) $quantity,
                $note,
            );
        } catch (\InvalidArgumentException $exception) {
            return $this->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }

        return $this->json([
            'success' => true,
            'message' => 'Product added to order successfully.',
            'item' => [
                'id' => $orderItem->getId(),
                'productId' => $product->getId(),
                'productName' => $product->getName(),
                'quantity' => $orderItem->getQuantity(),
                'unitPrice' => $orderItem->getUnitPrice(),
                'status' => $orderItem->getStatus(),
                'station' => [
                    'id' => $product->getStation()?->getId(),
                    'name' => $product->getStation()?->getName(),
                ],
            ],
        ], Response::HTTP_CREATED);
    }

    /**
     * Returns an order with all its items.
     */
    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $order = $this->orderRepository->findWithItems($id);

        if ($order === null) {
            return $this->json([
                'success' => false,
                'message' => 'Order not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        return $this->json([
            'success' => true,
            'order' => $this->serializeOrder($order),
        ]);
    }

    /**
     * Converts an order into JSON-compatible data.
     */
    private function serializeOrder(Order $order): array
    {
        $items = [];

        foreach ($order->getOrderItems() as $item) {
            $product = $item->getProduct();
            $station = $item->getStation();

            $items[] = [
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

        return [
            'id' => $order->getId(),
            'orderNumber' => $order->getOrderNumber(),
            'status' => $order->getStatus(),
            'createdAt' => $order->getCreatedAt()->format(
                \DateTimeInterface::ATOM
            ),
            'note' => $order->getNote(),
            'table' => [
                'id' => $order->getRestaurantTable()->getId(),
                'number' => $order->getRestaurantTable()->getTableNumber(),
            ],
            'waiter' => [
                'id' => $order->getWaiter()->getId(),
                'firstName' => $order->getWaiter()->getFirstName(),
                'lastName' => $order->getWaiter()->getLastName(),
            ],
            'items' => $items,
        ];
    }
}
