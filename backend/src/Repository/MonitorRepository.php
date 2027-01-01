<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Monitor;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Monitor>
 */
class MonitorRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Monitor::class);
    }

    /**
     * Finds an active monitor by its token hash.
     */
    public function findActiveByTokenHash(string $tokenHash): ?Monitor
    {
        return $this->findOneBy([
            'tokenHash' => $tokenHash,
            'isActive' => true,
        ]);
    }
}
