<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\OrderItem;
use App\Repository\OrderItemRepository;
use App\Service\StationOrderService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class StationOrderServiceTest extends TestCase
{
    private OrderItemRepository $orderItemRepository;
    private EntityManagerInterface $entityManager;
    private StationOrderService $stationOrderService;

    protected function setUp(): void
    {
        $this->orderItemRepository = $this->createStub(
            OrderItemRepository::class
        );

        $this->entityManager = $this->createStub(
            EntityManagerInterface::class
        );

        $this->stationOrderService = new StationOrderService(
            $this->orderItemRepository,
            $this->entityManager
        );
    }

    public function testGetActiveItemsReturnsStationItems(): void
    {
        $stationId = 1;

        $items = [
            $this->createStub(OrderItem::class),
            $this->createStub(OrderItem::class),
        ];

        $repository = $this->createMock(OrderItemRepository::class);

        $repository
            ->expects($this->once())
            ->method('findPendingByStation')
            ->with($stationId)
            ->willReturn($items);

        $service = new StationOrderService(
            $repository,
            $this->entityManager
        );

        $result = $service->getActiveItems($stationId);

        self::assertSame($items, $result);
        self::assertCount(2, $result);
    }

    public function testStartPreparingSuccessfully(): void
    {
        $orderItem = new OrderItem();
        $orderItem->setStatus('pending');

        $entityManager = $this->createMock(EntityManagerInterface::class);

        $entityManager
            ->expects($this->once())
            ->method('flush');

        $service = new StationOrderService(
            $this->orderItemRepository,
            $entityManager
        );

        $result = $service->startPreparing($orderItem);

        self::assertSame($orderItem, $result);
        self::assertSame('preparing', $orderItem->getStatus());
    }

    public function testCannotStartPreparingAnItemThatIsNotPending(): void
    {
        $orderItem = new OrderItem();
        $orderItem->setStatus('preparing');

        $entityManager = $this->createMock(EntityManagerInterface::class);

        $entityManager
            ->expects($this->never())
            ->method('flush');

        $service = new StationOrderService(
            $this->orderItemRepository,
            $entityManager
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Only pending order items can be started.'
        );

        $service->startPreparing($orderItem);
    }

    public function testMarkAsReadyFromPreparingSuccessfully(): void
    {
        $orderItem = new OrderItem();
        $orderItem->setStatus('preparing');

        $entityManager = $this->createMock(EntityManagerInterface::class);

        $entityManager
            ->expects($this->once())
            ->method('flush');

        $service = new StationOrderService(
            $this->orderItemRepository,
            $entityManager
        );

        $result = $service->markAsReady($orderItem);

        self::assertSame($orderItem, $result);
        self::assertSame('ready', $orderItem->getStatus());
    }

    public function testMarkAsReadyFromPendingSuccessfully(): void
    {
        $orderItem = new OrderItem();
        $orderItem->setStatus('pending');

        $entityManager = $this->createMock(EntityManagerInterface::class);

        $entityManager
            ->expects($this->once())
            ->method('flush');

        $service = new StationOrderService(
            $this->orderItemRepository,
            $entityManager
        );

        $result = $service->markAsReady($orderItem);

        self::assertSame($orderItem, $result);
        self::assertSame('ready', $orderItem->getStatus());
    }

    public function testCannotMarkAlreadyReadyItemAsReady(): void
    {
        $orderItem = new OrderItem();
        $orderItem->setStatus('ready');

        $entityManager = $this->createMock(EntityManagerInterface::class);

        $entityManager
            ->expects($this->never())
            ->method('flush');

        $service = new StationOrderService(
            $this->orderItemRepository,
            $entityManager
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'This order item cannot be marked as ready.'
        );

        $service->markAsReady($orderItem);
    }
}
