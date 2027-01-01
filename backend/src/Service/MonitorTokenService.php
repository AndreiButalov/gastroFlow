<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Monitor;
use App\Repository\MonitorRepository;

class MonitorTokenService
{
    public function __construct(
        private readonly MonitorRepository $monitorRepository,
    ) {
    }

    /**
     * Generates a secure plain-text token.
     */
    public function generateToken(): string
    {
        return 'gfmon_' . bin2hex(random_bytes(32));
    }

    /**
     * Returns the SHA-256 hash of a token.
     */
    public function hashToken(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    /**
     * Finds an active monitor by its plain-text token.
     */
    public function findMonitorByToken(string $plainToken): ?Monitor
    {
        return $this->monitorRepository->findActiveByTokenHash(
            $this->hashToken($plainToken)
        );
    }
}
