<?php

namespace App\Repository;

use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Product>
 */
class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    /**
     * Findet alle verfügbaren Produkte.
     *
     * @return Product[]
     */
    public function findAvailableOrdered(): array
    {
        return $this->createQueryBuilder('p')
            ->innerJoin('p.category', 'c')
            ->addSelect('c')
            ->andWhere('p.isAvailable = :available')
            ->andWhere('c.isActive = :active')
            ->setParameter('available', true)
            ->setParameter('active', true)
            ->orderBy('c.sortOrder', 'ASC')
            ->addOrderBy('p.sortOrder', 'ASC')
            ->addOrderBy('p.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Findet verfügbare Produkte einer bestimmten Kategorie.
     *
     * @return Product[]
     */
    public function findAvailableByCategory(int $categoryId): array
    {
        return $this->createQueryBuilder('p')
            ->innerJoin('p.category', 'c')
            ->addSelect('c')
            ->andWhere('c.id = :categoryId')
            ->andWhere('p.isAvailable = :available')
            ->andWhere('c.isActive = :active')
            ->setParameter('categoryId', $categoryId)
            ->setParameter('available', true)
            ->setParameter('active', true)
            ->orderBy('p.sortOrder', 'ASC')
            ->addOrderBy('p.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Findet ein einzelnes verfügbares Produkt anhand seiner ID.
     */
    public function findAvailableById(int $id): ?Product
    {
        return $this->createQueryBuilder('p')
            ->innerJoin('p.category', 'c')
            ->addSelect('c')
            ->andWhere('p.id = :id')
            ->andWhere('p.isAvailable = :available')
            ->andWhere('c.isActive = :active')
            ->setParameter('id', $id)
            ->setParameter('available', true)
            ->setParameter('active', true)
            ->getQuery()
            ->getOneOrNullResult();
    }
}