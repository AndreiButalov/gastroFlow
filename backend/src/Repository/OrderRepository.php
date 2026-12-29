<?php

namespace App\Repository;

use App\Entity\Order;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Order>
 */
class OrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Order::class);
    }

    /**
     * Findet alle offenen Bestellungen.
     *
     * @return Order[]
     */
    public function findOpenOrders(): array
    {
        return $this->createQueryBuilder('o')
            ->leftJoin('o.restaurantTable', 't')
            ->addSelect('t')
            ->leftJoin('o.waiter', 'w')
            ->addSelect('w')
            ->leftJoin('o.orderItems', 'oi')
            ->addSelect('oi')
            ->leftJoin('oi.product', 'p')
            ->addSelect('p')
            ->leftJoin('oi.station', 's')
            ->addSelect('s')
            ->andWhere('o.status = :status')
            ->setParameter('status', 'open')
            ->orderBy('o.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Findet alle offenen Bestellungen eines Tisches.
     *
     * @return Order[]
     */
    public function findOpenOrdersByTable(int $tableId): array
    {
        return $this->createQueryBuilder('o')
            ->leftJoin('o.orderItems', 'oi')
            ->addSelect('oi')
            ->leftJoin('oi.product', 'p')
            ->addSelect('p')
            ->leftJoin('oi.station', 's')
            ->addSelect('s')
            ->andWhere('o.restaurantTable = :tableId')
            ->andWhere('o.status = :status')
            ->setParameter('tableId', $tableId)
            ->setParameter('status', 'open')
            ->orderBy('o.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Findet eine Bestellung inklusive ihrer Positionen.
     */
    public function findWithItems(int $id): ?Order
    {
        return $this->createQueryBuilder('o')
            ->leftJoin('o.restaurantTable', 't')
            ->addSelect('t')
            ->leftJoin('o.waiter', 'w')
            ->addSelect('w')
            ->leftJoin('o.orderItems', 'oi')
            ->addSelect('oi')
            ->leftJoin('oi.product', 'p')
            ->addSelect('p')
            ->leftJoin('oi.station', 's')
            ->addSelect('s')
            ->andWhere('o.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Findet alle Bestellungen inklusive ihrer Positionen.
     *
     * @return Order[]
     */
    public function findAllWithItems(?string $status = null): array
    {
        $queryBuilder = $this->createQueryBuilder('o')
            ->leftJoin('o.restaurantTable', 't')
            ->addSelect('t')
            ->leftJoin('o.waiter', 'w')
            ->addSelect('w')
            ->leftJoin('o.orderItems', 'oi')
            ->addSelect('oi')
            ->leftJoin('oi.product', 'p')
            ->addSelect('p')
            ->leftJoin('oi.station', 's')
            ->addSelect('s')
            ->orderBy('o.createdAt', 'DESC');

        if ($status !== null) {
            $queryBuilder
                ->andWhere('o.status = :status')
                ->setParameter('status', $status);
        }

        return $queryBuilder
            ->getQuery()
            ->getResult();
    }
}