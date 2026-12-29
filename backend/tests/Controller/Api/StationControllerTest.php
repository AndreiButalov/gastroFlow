<?php

declare(strict_types=1);

namespace App\Tests\Controller\Api;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\Product;
use App\Entity\RestaurantTable;
use App\Entity\Station;
use App\Repository\OrderItemRepository;
use App\Repository\StationRepository;
use App\Service\StationOrderService;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class StationControllerTest extends WebTestCase
{
    public function testOrdersReturnsActiveStationItems(): void
    {
        $client = static::createClient();

        $station = $this->createStation(1, 'Küche', 'KITCHEN');
        $item = $this->createOrderItem(10, 'Pizza Margherita', 'pending');

        $stationRepository = $this->createMock(StationRepository::class);
        $stationRepository->expects($this->once())
            ->method('find')
            ->with(1)
            ->willReturn($station);

        $stationOrderService = $this->createMock(StationOrderService::class);
        $stationOrderService->expects($this->once())
            ->method('getActiveItems')
            ->with(1)
            ->willReturn([$item]);

        $this->setStationControllerServices(
            $stationRepository,
            $this->createStub(OrderItemRepository::class),
            $stationOrderService
        );

        $client->request('GET', '/api/stations/1/orders');

        self::assertResponseIsSuccessful();

        $response = $this->getJsonResponse($client);

        self::assertTrue($response['success']);
        self::assertSame('Küche', $response['station']['name']);
        self::assertSame('KITCHEN', $response['station']['code']);
        self::assertSame(1, $response['count']);
        self::assertSame(
            'Pizza Margherita',
            $response['items'][0]['product']['name']
        );
        self::assertSame('pending', $response['items'][0]['status']);
        self::assertSame('T01', $response['items'][0]['table']['number']);
    }

    public function testOrdersReturnsEmptyListWhenNoItemsExist(): void
    {
        $client = static::createClient();

        $station = $this->createStation(1, 'Bar', 'BAR');

        $stationRepository = $this->createMock(StationRepository::class);
        $stationRepository->expects($this->once())
            ->method('find')
            ->with(1)
            ->willReturn($station);

        $stationOrderService = $this->createMock(StationOrderService::class);
        $stationOrderService->expects($this->once())
            ->method('getActiveItems')
            ->with(1)
            ->willReturn([]);

        $this->setStationControllerServices(
            $stationRepository,
            $this->createStub(OrderItemRepository::class),
            $stationOrderService
        );

        $client->request('GET', '/api/stations/1/orders');

        self::assertResponseIsSuccessful();

        $response = $this->getJsonResponse($client);

        self::assertTrue($response['success']);
        self::assertSame(0, $response['count']);
        self::assertSame([], $response['items']);
    }

    public function testOrdersReturns404ForInactiveStation(): void
    {
        $client = static::createClient();

        $station = $this->createStation(1, 'Küche', 'KITCHEN', false);

        $stationRepository = $this->createMock(StationRepository::class);
        $stationRepository->expects($this->once())
            ->method('find')
            ->with(1)
            ->willReturn($station);

        $stationOrderService = $this->createMock(StationOrderService::class);
        $stationOrderService->expects($this->never())
            ->method('getActiveItems');

        $this->setStationControllerServices(
            $stationRepository,
            $this->createStub(OrderItemRepository::class),
            $stationOrderService
        );

        $client->request('GET', '/api/stations/1/orders');

        self::assertResponseStatusCodeSame(404);

        $response = $this->getJsonResponse($client);

        self::assertFalse($response['success']);
        self::assertSame(
            'Station not found or inactive.',
            $response['message']
        );
    }

    public function testStartItemSuccessfully(): void
    {
        $client = static::createClient();

        $station = $this->createStation(1, 'Küche', 'KITCHEN');
        $item = $this->createOrderItem(10, 'Pizza Margherita', 'pending');

        $this->setStationControllerServices(
            $this->createStationRepositoryMock($station),
            $this->createOrderItemRepositoryMock($item),
            $this->createStationOrderServiceMock(
                'startPreparing',
                'preparing'
            )
        );

        $client->request('PATCH', '/api/stations/1/items/10/start');

        self::assertResponseIsSuccessful();

        $response = $this->getJsonResponse($client);

        self::assertTrue($response['success']);
        self::assertSame(
            'Order item is now being prepared.',
            $response['message']
        );
        self::assertSame('preparing', $response['item']['status']);
    }

    public function testReadyItemSuccessfully(): void
    {
        $client = static::createClient();

        $station = $this->createStation(1, 'Küche', 'KITCHEN');
        $item = $this->createOrderItem(10, 'Pizza Margherita', 'preparing');

        $this->setStationControllerServices(
            $this->createStationRepositoryMock($station),
            $this->createOrderItemRepositoryMock($item),
            $this->createStationOrderServiceMock(
                'markAsReady',
                'ready'
            )
        );

        $client->request('PATCH', '/api/stations/1/items/10/ready');

        self::assertResponseIsSuccessful();

        $response = $this->getJsonResponse($client);

        self::assertTrue($response['success']);
        self::assertSame(
            'Order item is ready.',
            $response['message']
        );
        self::assertSame('ready', $response['item']['status']);
    }

    public function testCannotAccessItemFromAnotherStation(): void
    {
        $client = static::createClient();

        $station = $this->createStation(1, 'Küche', 'KITCHEN');
        $otherStation = $this->createStation(2, 'Bar', 'BAR');

        $item = $this->createOrderItem(
            10,
            'Cola',
            'pending',
            $otherStation
        );

        $stationOrderService = $this->createMock(StationOrderService::class);
        $stationOrderService->expects($this->never())
            ->method('startPreparing');

        $this->setStationControllerServices(
            $this->createStationRepositoryMock($station),
            $this->createOrderItemRepositoryMock($item),
            $stationOrderService
        );

        $client->request('PATCH', '/api/stations/1/items/10/start');

        self::assertResponseStatusCodeSame(403);

        $response = $this->getJsonResponse($client);

        self::assertFalse($response['success']);
        self::assertSame(
            'This order item does not belong to this station.',
            $response['message']
        );
    }

    public function testReturns404WhenOrderItemDoesNotExist(): void
    {
        $client = static::createClient();

        $station = $this->createStation(1, 'Küche', 'KITCHEN');

        $stationOrderService = $this->createMock(StationOrderService::class);
        $stationOrderService->expects($this->never())
            ->method('startPreparing');

        $this->setStationControllerServices(
            $this->createStationRepositoryMock($station),
            $this->createOrderItemRepositoryMock(null),
            $stationOrderService
        );

        $client->request('PATCH', '/api/stations/1/items/999/start');

        self::assertResponseStatusCodeSame(404);

        $response = $this->getJsonResponse($client);

        self::assertFalse($response['success']);
        self::assertSame(
            'Order item not found.',
            $response['message']
        );
    }

    private function createStation(
        int $id,
        string $name,
        string $code,
        bool $active = true
    ): Station {
        $station = $this->createStub(Station::class);

        $station->method('getId')->willReturn($id);
        $station->method('getName')->willReturn($name);
        $station->method('getCode')->willReturn($code);
        $station->method('isActive')->willReturn($active);

        return $station;
    }

    private function createOrderItem(
        int $id,
        string $productName,
        string $initialStatus,
        ?Station $station = null
    ): OrderItem {
        $station ??= $this->createStation(1, 'Küche', 'KITCHEN');

        $table = $this->createStub(RestaurantTable::class);
        $table->method('getId')->willReturn(1);
        $table->method('getTableNumber')->willReturn('T01');

        $order = $this->createStub(Order::class);
        $order->method('getId')->willReturn(5);
        $order->method('getOrderNumber')
            ->willReturn('GF-20261229-1234');
        $order->method('getCreatedAt')
            ->willReturn(new \DateTimeImmutable('2026-12-29 12:00:00'));
        $order->method('getRestaurantTable')->willReturn($table);

        $product = $this->createStub(Product::class);
        $product->method('getId')->willReturn(20);
        $product->method('getName')->willReturn($productName);

        $item = $this->createStub(OrderItem::class);

        $currentStatus = $initialStatus;

        $item->method('getId')->willReturn($id);
        $item->method('getProduct')->willReturn($product);
        $item->method('getStation')->willReturn($station);
        $item->method('getRestaurantOrder')->willReturn($order);
        $item->method('getQuantity')->willReturn(2);
        $item->method('getUnitPrice')->willReturn('10.50');
        $item->method('getNote')->willReturn(null);
        $item->method('getCreatedAt')
            ->willReturn(new \DateTimeImmutable('2026-12-29 12:00:00'));

        $item->method('getStatus')->willReturnCallback(
            static function () use (&$currentStatus): string {
                return $currentStatus;
            }
        );

        $item->method('setStatus')->willReturnCallback(
            static function (string $newStatus) use (&$currentStatus, $item): OrderItem {
                $currentStatus = $newStatus;

                return $item;
            }
        );

        return $item;
    }

    private function createStationRepositoryMock(
        Station $station
    ): StationRepository {
        $repository = $this->createMock(StationRepository::class);

        $repository->expects($this->once())
            ->method('find')
            ->with(1)
            ->willReturn($station);

        return $repository;
    }

    private function createOrderItemRepositoryMock(
        ?OrderItem $item
    ): OrderItemRepository {
        $repository = $this->createMock(OrderItemRepository::class);

        $repository->expects($this->once())
            ->method('find')
            ->willReturnCallback(
                static fn (int $id): ?OrderItem => $id === 10 ? $item : null
            );

        return $repository;
    }

    private function createStationOrderServiceMock(
        string $method,
        string $newStatus
    ): StationOrderService {
        $service = $this->createMock(StationOrderService::class);

        $service
            ->expects($this->once())
            ->method($method)
            ->with($this->isInstanceOf(OrderItem::class))
            ->willReturnCallback(
                static function (OrderItem $item) use ($newStatus): OrderItem {
                    $item->setStatus($newStatus);

                    return $item;
                }
            );

        return $service;
    }

    private function setStationControllerServices(
        StationRepository $stationRepository,
        OrderItemRepository $orderItemRepository,
        StationOrderService $stationOrderService
    ): void {
        $container = static::getContainer();

        $container->set(StationRepository::class, $stationRepository);
        $container->set(OrderItemRepository::class, $orderItemRepository);
        $container->set(StationOrderService::class, $stationOrderService);
    }

    private function getJsonResponse($client): array
    {
        return json_decode(
            $client->getResponse()->getContent(),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }
}
