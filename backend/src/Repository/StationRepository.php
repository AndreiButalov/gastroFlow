<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Station;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Station>
 */
class StationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Station::class);
    }

    /**
     * Finds an active station by its unique code.
     */
    public function findActiveByCode(string $code): ?Station
    {
        return $this->findOneBy([
            'code' => $code,
            'isActive' => true,
        ]);
    }
}