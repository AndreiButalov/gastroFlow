<?php

namespace App\Repository;

use App\Entity\OrderItem;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<OrderItem>
 */
class OrderItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OrderItem::class);
    }

    /**
     * Findet alle offenen Bestellpositionen einer Station.
     *
     * @return OrderItem[]
     */
    public function findPendingByStation(int $stationId): array
    {
        return $this->createQueryBuilder('oi')
            ->innerJoin('oi.restaurantOrder', 'o')
            ->addSelect('o')
            ->innerJoin('oi.product', 'p')
            ->addSelect('p')
            ->innerJoin('o.restaurantTable', 't')
            ->addSelect('t')
            ->andWhere('oi.station = :stationId')
            ->andWhere('oi.status IN (:statuses)')
            ->setParameter('stationId', $stationId)
            ->setParameter('statuses', ['pending', 'preparing'])
            ->orderBy('oi.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Findet alle Bestellpositionen einer Station mit einem bestimmten Status.
     *
     * @return OrderItem[]
     */
    public function findByStationAndStatus(
        int $stationId,
        string $status
    ): array {
        return $this->createQueryBuilder('oi')
            ->innerJoin('oi.restaurantOrder', 'o')
            ->addSelect('o')
            ->innerJoin('oi.product', 'p')
            ->addSelect('p')
            ->innerJoin('o.restaurantTable', 't')
            ->addSelect('t')
            ->andWhere('oi.station = :stationId')
            ->andWhere('oi.status = :status')
            ->setParameter('stationId', $stationId)
            ->setParameter('status', $status)
            ->orderBy('oi.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Findet alle Positionen einer Bestellung.
     *
     * @return OrderItem[]
     */
    public function findByOrder(int $orderId): array
    {
        return $this->createQueryBuilder('oi')
            ->innerJoin('oi.product', 'p')
            ->addSelect('p')
            ->innerJoin('oi.station', 's')
            ->addSelect('s')
            ->andWhere('oi.restaurantOrder = :orderId')
            ->setParameter('orderId', $orderId)
            ->orderBy('oi.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Findet alle noch nicht fertigen Bestellpositionen.
     *
     * @return OrderItem[]
     */
    public function findAllPending(): array
    {
        return $this->createQueryBuilder('oi')
            ->innerJoin('oi.restaurantOrder', 'o')
            ->addSelect('o')
            ->innerJoin('oi.product', 'p')
            ->addSelect('p')
            ->innerJoin('oi.station', 's')
            ->addSelect('s')
            ->andWhere('oi.status IN (:statuses)')
            ->setParameter('statuses', ['pending', 'preparing'])
            ->orderBy('oi.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }
}