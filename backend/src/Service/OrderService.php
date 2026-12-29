<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\Product;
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

    /**
     * Adds a product to an existing order.
     */
    public function addProductToOrder(
        Order $order,
        Product $product,
        int $quantity = 1,
        ?string $note = null,
    ): OrderItem {
        if (!$product->isAvailable()) {
            throw new \InvalidArgumentException(
                'This product is currently unavailable.'
            );
        }

        $station = $product->getStation();

        if ($station === null || !$station->isActive()) {
            throw new \InvalidArgumentException(
                'The assigned station is not available.'
            );
        }

        $price = $product->getPrice();

        if ($price === null) {
            throw new \InvalidArgumentException(
                'The product has no valid price.'
            );
        }

        $orderItem = new OrderItem();

        $orderItem
            ->setQuantity($quantity)
            ->setUnitPrice($price)
            ->setProduct($product)
            ->setStation($station)
            ->setNote($note);

        $order->addOrderItem($orderItem);

        $this->entityManager->persist($orderItem);
        $this->entityManager->flush();

        return $orderItem;
    }
}
