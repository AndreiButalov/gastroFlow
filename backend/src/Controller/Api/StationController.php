<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\OrderItem;
use App\Repository\OrderItemRepository;
use App\Repository\StationRepository;
use App\Service\StationOrderService;
use App\Security\MonitorUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;

#[Route('/api/stations', name: 'api_stations_')]
class StationController extends AbstractController
{
    public function __construct(
        private readonly StationRepository $stationRepository,
        private readonly OrderItemRepository $orderItemRepository,
        private readonly StationOrderService $stationOrderService,
    ) {
    }

    /**
     * Returns all active order items for a station.
     */
    #[Route(
        '/{stationId}/orders',
        name: 'orders',
        methods: ['GET']
    )]
    public function orders(int $stationId): JsonResponse
    {
        $station = $this->stationRepository->find($stationId);

        if ($station === null || !$station->isActive()) {
            return $this->json([
                'success' => false,
                'message' => 'Station not found or inactive.',
            ], Response::HTTP_NOT_FOUND);
        }

        if (!$this->canMonitorAccessStation($stationId)) {
            return $this->json([
                'success' => false,
                'message' => 'Access denied for this station.',
            ], Response::HTTP_FORBIDDEN);
        }

        $items = $this->stationOrderService->getActiveItems($stationId);

        $data = [];

        foreach ($items as $item) {
            $data[] = $this->serializeOrderItem($item);
        }

        return $this->json([
            'success' => true,
            'station' => [
                'id' => $station->getId(),
                'name' => $station->getName(),
                'code' => $station->getCode(),
            ],
            'count' => count($data),
            'items' => $data,
        ]);
    }

    /**
     * Starts preparing an order item.
     */
    #[Route('/{stationId}/items/{itemId}/start', name: 'start_item', methods: ['PATCH'])]
    public function startItem(
        int $stationId,
        int $itemId,
    ): JsonResponse {
        $orderItem = $this->findStationOrderItem($stationId, $itemId);

        if ($orderItem instanceof JsonResponse) {
            return $orderItem;
        }

        try {
            $this->stationOrderService->startPreparing($orderItem);
        } catch (\InvalidArgumentException $exception) {
            return $this->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], Response::HTTP_CONFLICT);
        }

        return $this->json([
            'success' => true,
            'message' => 'Order item is now being prepared.',
            'item' => $this->serializeOrderItem($orderItem),
        ]);
    }

    /**
     * Marks an order item as ready.
     */
    #[Route('/{stationId}/items/{itemId}/ready', name: 'ready_item', methods: ['PATCH'])]
    public function readyItem(
        int $stationId,
        int $itemId,
    ): JsonResponse {
        $orderItem = $this->findStationOrderItem($stationId, $itemId);
   
        if ($orderItem instanceof JsonResponse) {
            return $orderItem;
        }

        try {
            $this->stationOrderService->markAsReady($orderItem);
        } catch (\InvalidArgumentException $exception) {
            return $this->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], Response::HTTP_CONFLICT);
        }

        return $this->json([
            'success' => true,
            'message' => 'Order item is ready.',
            'item' => $this->serializeOrderItem($orderItem),
        ]);
    }

    /**
     * Finds an order item belonging to the requested station.
     */
    private function findStationOrderItem(
        int $stationId,
        int $itemId,
    ): OrderItem|JsonResponse {
        $station = $this->stationRepository->find($stationId);

        if ($station === null || !$station->isActive()) {
            return $this->json([
                'success' => false,
                'message' => 'Station not found or inactive.',
            ], Response::HTTP_NOT_FOUND);
        }

        if (!$this->canMonitorAccessStation($stationId)) {
            return $this->json([
                'success' => false,
                'message' => 'Access denied for this station.',
            ], Response::HTTP_FORBIDDEN);
        }

        $orderItem = $this->orderItemRepository->find($itemId);

        if ($orderItem === null) {
            return $this->json([
                'success' => false,
                'message' => 'Order item not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        if ($orderItem->getStation()->getId() !== $stationId) {
            return $this->json([
                'success' => false,
                'message' => 'This order item does not belong to this station.',
            ], Response::HTTP_FORBIDDEN);
        }

        return $orderItem;
    }

    /**
     * Converts an order item into JSON-compatible data.
     */
    private function serializeOrderItem(OrderItem $item): array
    {
        $order = $item->getRestaurantOrder();
        $product = $item->getProduct();
        $table = $order->getRestaurantTable();

        return [
            'id' => $item->getId(),
            'product' => [
                'id' => $product->getId(),
                'name' => $product->getName(),
            ],
            'quantity' => $item->getQuantity(),
            'unitPrice' => $item->getUnitPrice(),
            'status' => $item->getStatus(),
            'note' => $item->getNote(),
            'createdAt' => $item->getCreatedAt()->format(
                \DateTimeInterface::ATOM
            ),
            'order' => [
                'id' => $order->getId(),
                'orderNumber' => $order->getOrderNumber(),
                'createdAt' => $order->getCreatedAt()->format(
                    \DateTimeInterface::ATOM
                ),
            ],
            'table' => [
                'id' => $table->getId(),
                'number' => $table->getTableNumber(),
            ],
        ];
    }

    /**
     * Returns an active station by its unique code.
     */
    #[Route('/by-code/{code}', name: 'by_code', methods: ['GET'])]
    public function findByCode(string $code): JsonResponse
    {
        $station = $this->stationRepository->findActiveByCode($code);

        if ($station === null) {
            return $this->json([
                'success' => false,
                'message' => 'Station not found or inactive.',
            ], Response::HTTP_NOT_FOUND);
        }

        return $this->json([
            'success' => true,
            'station' => [
                'id' => $station->getId(),
                'name' => $station->getName(),
                'code' => $station->getCode(),
            ],
        ]);
    }

    /**
     * Checks whether the authenticated monitor belongs to the requested station.
     */
    private function canMonitorAccessStation(int $stationId): bool
    {
        $user = $this->getUser();

        if (!$user instanceof MonitorUser) {
            return false;
        }

        return $user->getMonitor()->getStation()->getId() === $stationId;
    }
}
