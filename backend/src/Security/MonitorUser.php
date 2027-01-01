<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\Monitor;
use Symfony\Component\Security\Core\User\UserInterface;

class MonitorUser implements UserInterface
{
    public function __construct(
        private readonly Monitor $monitor,
    ) {
    }

    public function getMonitor(): Monitor { return $this->monitor; }

    public function getUserIdentifier(): string { return 'monitor_' . $this->monitor->getId(); }

    public function getRoles(): array { return ['ROLE_STATION_MONITOR']; }
    
    public function eraseCredentials(): void {}
}
