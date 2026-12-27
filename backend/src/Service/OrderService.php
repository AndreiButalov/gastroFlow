<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\OrderRepository;

class OrderService
{
    public function __construct(
        private readonly OrderRepository $orderRepository,
    ) {
    }
}