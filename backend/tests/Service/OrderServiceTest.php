<?php

namespace App\Tests\Service;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\Product;
use App\Entity\RestaurantTable;
use App\Entity\Station;
use App\Entity\User;
use App\Service\OrderService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class OrderServiceTest extends TestCase
{
    private EntityManagerInterface $entityManager;
    private OrderService $orderService;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(
            EntityManagerInterface::class
        );

        $this->orderService = new OrderService(
            $this->entityManager
        );
    }

    public function testCreateOrderSuccessfully(): void
    {
        $table = $this->createStub(RestaurantTable::class);
        $waiter = $this->createStub(User::class);

        $this->entityManager
            ->expects($this->once())
            ->method('persist')
            ->with($this->isInstanceOf(Order::class));

        $this->entityManager
            ->expects($this->once())
            ->method('flush');

        $order = $this->orderService->createOrder(
            $table,
            $waiter,
            'Ohne Zwiebeln'
        );

        self::assertInstanceOf(Order::class, $order);
        self::assertSame($table, $order->getRestaurantTable());
        self::assertSame($waiter, $order->getWaiter());
        self::assertSame('Ohne Zwiebeln', $order->getNote());

        self::assertMatchesRegularExpression(
            '/^\d{8}-\d{6}-\d{4}$/',
            $order->getOrderNumber()
        );
    }

    public function testAddProductToOrderSuccessfully(): void
    {
        $order = new Order();

        $station = $this->createStub(Station::class);
        $station
            ->method('isActive')
            ->willReturn(true);

        $product = $this->createStub(Product::class);

        $product
            ->method('isAvailable')
            ->willReturn(true);

        $product
            ->method('getStation')
            ->willReturn($station);

        $product
            ->method('getPrice')
            ->willReturn('12.50');

        $this->entityManager
            ->expects($this->once())
            ->method('persist')
            ->with($this->isInstanceOf(OrderItem::class));

        $this->entityManager
            ->expects($this->once())
            ->method('flush');

        $orderItem = $this->orderService->addProductToOrder(
            $order,
            $product,
            2,
            'Extra Käse'
        );

        self::assertInstanceOf(OrderItem::class, $orderItem);
        self::assertSame(2, $orderItem->getQuantity());
        self::assertSame('12.50', $orderItem->getUnitPrice());
        self::assertSame($product, $orderItem->getProduct());
        self::assertSame($station, $orderItem->getStation());
        self::assertSame('Extra Käse', $orderItem->getNote());
        self::assertCount(1, $order->getOrderItems());
    }

    public function testCannotAddUnavailableProduct(): void
    {
        $order = new Order();

        $product = $this->createStub(Product::class);

        $product
            ->method('isAvailable')
            ->willReturn(false);

        $this->entityManager
            ->expects($this->never())
            ->method('persist');

        $this->entityManager
            ->expects($this->never())
            ->method('flush');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'This product is currently unavailable.'
        );

        $this->orderService->addProductToOrder($order, $product);
    }

    public function testCannotAddProductWithInactiveStation(): void
    {
        $order = new Order();

        $station = $this->createStub(Station::class);
        $station
            ->method('isActive')
            ->willReturn(false);

        $product = $this->createStub(Product::class);

        $product
            ->method('isAvailable')
            ->willReturn(true);

        $product
            ->method('getStation')
            ->willReturn($station);

        $this->entityManager
            ->expects($this->never())
            ->method('persist');

        $this->entityManager
            ->expects($this->never())
            ->method('flush');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'The assigned station is not available.'
        );

        $this->orderService->addProductToOrder($order, $product);
    }

    public function testCannotAddProductWithoutPrice(): void
    {
        $order = new Order();

        $station = $this->createStub(Station::class);
        $station
            ->method('isActive')
            ->willReturn(true);

        $product = $this->createStub(Product::class);

        $product
            ->method('isAvailable')
            ->willReturn(true);

        $product
            ->method('getStation')
            ->willReturn($station);

        $product
            ->method('getPrice')
            ->willReturn(null);

        $this->entityManager
            ->expects($this->never())
            ->method('persist');

        $this->entityManager
            ->expects($this->never())
            ->method('flush');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'The product has no valid price.'
        );

        $this->orderService->addProductToOrder($order, $product);
    }
}
