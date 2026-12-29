<?php

declare(strict_types=1);

namespace App\Tests\Controller\Api;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\Product;
use App\Entity\RestaurantTable;
use App\Entity\Station;
use App\Entity\User;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use App\Repository\RestaurantTableRepository;
use App\Repository\UserRepository;
use App\Service\OrderService;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class OrderControllerTest extends WebTestCase
{
    public function testCreateOrderSuccessfully(): void
    {
        $client = static::createClient();

        $table = $this->createStub(RestaurantTable::class);
        $table->method('isActive')->willReturn(true);

        $waiter = $this->createStub(User::class);
        $waiter->method('isActive')->willReturn(true);

        $order = $this->createOrderStub($table, $waiter);

        $tableRepository = $this->createMock(RestaurantTableRepository::class);
        $tableRepository
            ->expects($this->once())
            ->method('find')
            ->with(1)
            ->willReturn($table);

        $userRepository = $this->createMock(UserRepository::class);
        $userRepository
            ->expects($this->once())
            ->method('find')
            ->with(1)
            ->willReturn($waiter);

        $orderService = $this->createMock(OrderService::class);
        $orderService
            ->expects($this->once())
            ->method('createOrder')
            ->with($table, $waiter, 'Testbestellung')
            ->willReturn($order);

        $this->setOrderControllerServices(
            $orderService,
            $this->createStub(OrderRepository::class),
            $this->createStub(ProductRepository::class),
            $tableRepository,
            $userRepository
        );

        $client->request(
            'POST',
            '/api/orders',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'tableId' => 1,
                'waiterId' => 1,
                'note' => 'Testbestellung',
            ], JSON_THROW_ON_ERROR)
        );

        self::assertResponseStatusCodeSame(201);

        $response = json_decode(
            $client->getResponse()->getContent(),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        self::assertTrue($response['success']);
        self::assertSame('Order created successfully.', $response['message']);
        self::assertSame('GF-20261229-1234', $response['order']['orderNumber']);
    }

    public function testCreateOrderRejectsInvalidData(): void
    {
        $client = static::createClient();

        $this->setOrderControllerServices(
            $this->createStub(OrderService::class),
            $this->createStub(OrderRepository::class),
            $this->createStub(ProductRepository::class),
            $this->createStub(RestaurantTableRepository::class),
            $this->createStub(UserRepository::class)
        );

        $client->request(
            'POST',
            '/api/orders',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'tableId' => 'invalid',
                'waiterId' => 1,
            ], JSON_THROW_ON_ERROR)
        );

        self::assertResponseStatusCodeSame(400);

        $response = json_decode(
            $client->getResponse()->getContent(),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        self::assertFalse($response['success']);
        self::assertSame(
            'tableId and waiterId are required.',
            $response['message']
        );
    }

    public function testShowOrderSuccessfully(): void
    {
        $client = static::createClient();

        $table = $this->createStub(RestaurantTable::class);
        $table->method('getId')->willReturn(1);
        $table->method('getTableNumber')->willReturn('T01');

        $waiter = $this->createStub(User::class);
        $waiter->method('getId')->willReturn(1);
        $waiter->method('getFirstName')->willReturn('Max');
        $waiter->method('getLastName')->willReturn('Mustermann');

        $order = $this->createOrderStub($table, $waiter);

        $orderRepository = $this->createMock(OrderRepository::class);
        $orderRepository
            ->expects($this->once())
            ->method('findWithItems')
            ->with(1)
            ->willReturn($order);

        $this->setOrderControllerServices(
            $this->createStub(OrderService::class),
            $orderRepository,
            $this->createStub(ProductRepository::class),
            $this->createStub(RestaurantTableRepository::class),
            $this->createStub(UserRepository::class)
        );

        $client->request('GET', '/api/orders/1');

        self::assertResponseIsSuccessful();

        $response = json_decode(
            $client->getResponse()->getContent(),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        self::assertTrue($response['success']);
        self::assertSame(1, $response['order']['id']);
        self::assertSame('GF-20261229-1234', $response['order']['orderNumber']);
        self::assertSame('open', $response['order']['status']);
        self::assertSame('T01', $response['order']['table']['number']);
        self::assertSame('Max', $response['order']['waiter']['firstName']);
        self::assertSame([], $response['order']['items']);
    }

    public function testShowReturns404WhenOrderDoesNotExist(): void
    {
        $client = static::createClient();

        $orderRepository = $this->createMock(OrderRepository::class);
        $orderRepository
            ->expects($this->once())
            ->method('findWithItems')
            ->with(999)
            ->willReturn(null);

        $this->setOrderControllerServices(
            $this->createStub(OrderService::class),
            $orderRepository,
            $this->createStub(ProductRepository::class),
            $this->createStub(RestaurantTableRepository::class),
            $this->createStub(UserRepository::class)
        );

        $client->request('GET', '/api/orders/999');

        self::assertResponseStatusCodeSame(404);

        $response = json_decode(
            $client->getResponse()->getContent(),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        self::assertFalse($response['success']);
        self::assertSame('Order not found.', $response['message']);
    }

    public function testAddProductToOrderSuccessfully(): void
    {
        $client = static::createClient();

        $order = $this->createStub(Order::class);
        $order->method('getStatus')->willReturn('open');

        $station = $this->createStub(Station::class);
        $station->method('getId')->willReturn(1);
        $station->method('getName')->willReturn('Küche');

        $product = $this->createStub(Product::class);
        $product->method('getId')->willReturn(10);
        $product->method('getName')->willReturn('Pizza Margherita');
        $product->method('getStation')->willReturn($station);

        $orderItem = $this->createStub(OrderItem::class);
        $orderItem->method('getId')->willReturn(20);
        $orderItem->method('getQuantity')->willReturn(2);
        $orderItem->method('getUnitPrice')->willReturn('10.50');
        $orderItem->method('getStatus')->willReturn('pending');

        $orderRepository = $this->createMock(OrderRepository::class);
        $orderRepository
            ->expects($this->once())
            ->method('findWithItems')
            ->with(1)
            ->willReturn($order);

        $productRepository = $this->createMock(ProductRepository::class);
        $productRepository
            ->expects($this->once())
            ->method('findAvailableById')
            ->with(10)
            ->willReturn($product);

        $orderService = $this->createMock(OrderService::class);
        $orderService
            ->expects($this->once())
            ->method('addProductToOrder')
            ->with($order, $product, 2, null)
            ->willReturn($orderItem);

        $this->setOrderControllerServices(
            $orderService,
            $orderRepository,
            $productRepository,
            $this->createStub(RestaurantTableRepository::class),
            $this->createStub(UserRepository::class)
        );

        $client->request(
            'POST',
            '/api/orders/1/items',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'productId' => 10,
                'quantity' => 2,
            ], JSON_THROW_ON_ERROR)
        );

        self::assertResponseStatusCodeSame(201);

        $response = json_decode(
            $client->getResponse()->getContent(),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        self::assertTrue($response['success']);
        self::assertSame('Pizza Margherita', $response['item']['productName']);
        self::assertSame(2, $response['item']['quantity']);
        self::assertSame('10.50', $response['item']['unitPrice']);
        self::assertSame('pending', $response['item']['status']);
        self::assertSame('Küche', $response['item']['station']['name']);
    }

    private function createOrderStub(
        RestaurantTable $table,
        User $waiter
    ): Order {
        $order = $this->createStub(Order::class);

        $order->method('getId')->willReturn(1);
        $order->method('getOrderNumber')->willReturn('GF-20261229-1234');
        $order->method('getStatus')->willReturn('open');
        $order->method('getCreatedAt')->willReturn(
            new \DateTimeImmutable('2026-12-29 12:00:00')
        );
        $order->method('getNote')->willReturn('Testbestellung');
        $order->method('getRestaurantTable')->willReturn($table);
        $order->method('getWaiter')->willReturn($waiter);
        $order->method('getOrderItems')->willReturn(new ArrayCollection());

        return $order;
    }

    private function setOrderControllerServices(
        OrderService $orderService,
        OrderRepository $orderRepository,
        ProductRepository $productRepository,
        RestaurantTableRepository $tableRepository,
        UserRepository $userRepository
    ): void {
        $container = static::getContainer();

        $container->set(OrderService::class, $orderService);
        $container->set(OrderRepository::class, $orderRepository);
        $container->set(ProductRepository::class, $productRepository);
        $container->set(RestaurantTableRepository::class, $tableRepository);
        $container->set(UserRepository::class, $userRepository);
    }
}
