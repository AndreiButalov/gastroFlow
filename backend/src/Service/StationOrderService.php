<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\OrderItem;
use App\Repository\OrderItemRepository;
use Doctrine\ORM\EntityManagerInterface;

class StationOrderService
{
    public function __construct(
        private readonly OrderItemRepository $orderItemRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * Returns all pending and preparing order items for a station.
     */
    public function getActiveItems(int $stationId): array
    {
        return $this->orderItemRepository->findPendingByStation($stationId);
    }

    /**
     * Marks an order item as being prepared.
     */
    public function startPreparing(OrderItem $orderItem): OrderItem
    {
        if ($orderItem->getStatus() !== 'pending') {
            throw new \InvalidArgumentException(
                'Only pending order items can be started.'
            );
        }

        $orderItem->setStatus('preparing');

        $this->entityManager->flush();

        return $orderItem;
    }

    /**
     * Marks an order item as ready.
     */
    public function markAsReady(OrderItem $orderItem): OrderItem
    {
        if (!in_array($orderItem->getStatus(), ['pending', 'preparing'], true)) {
            throw new \InvalidArgumentException(
                'This order item cannot be marked as ready.'
            );
        }

        $orderItem->setStatus('ready');

        $this->entityManager->flush();

        return $orderItem;
    }
}
