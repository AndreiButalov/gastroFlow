<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Order;
use App\Entity\RestaurantTable;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class OrderService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * Creates a new order for a restaurant table.
     */
    public function createOrder(
        RestaurantTable $restaurantTable,
        User $waiter,
        ?string $note = null,
    ): Order {
        $order = new Order();

        $orderNumber = sprintf(
            '%s-%04d',
            (new \DateTimeImmutable())->format('Ymd-His'),
            random_int(1000, 9999),
        );

        $order
            ->setOrderNumber($orderNumber)
            ->setRestaurantTable($restaurantTable)
            ->setWaiter($waiter)
            ->setNote($note);

        $this->entityManager->persist($order);
        $this->entityManager->flush();

        return $order;
    }
}