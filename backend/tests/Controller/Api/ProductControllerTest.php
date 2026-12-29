<?php

declare(strict_types=1);

namespace App\Tests\Controller\Api;

use App\Entity\Category;
use App\Entity\Product;
use App\Entity\Station;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ProductControllerTest extends WebTestCase
{
    public function testProductsReturnsAvailableProductsAsJson(): void
    {
        $client = static::createClient();

        $product = $this->createStub(Product::class);
        $category = $this->createStub(Category::class);
        $station = $this->createStub(Station::class);

        $product->method('getId')->willReturn(1);
        $product->method('getName')->willReturn('Pizza Margherita');
        $product->method('getDescription')->willReturn('Pizza mit Tomaten und Mozzarella');
        $product->method('getPrice')->willReturn('10.50');
        $product->method('getImagePath')->willReturn(null);
        $product->method('getSortOrder')->willReturn(1);
        $product->method('getCategory')->willReturn($category);
        $product->method('getStation')->willReturn($station);

        $category->method('getId')->willReturn(1);
        $category->method('getName')->willReturn('Hauptgerichte');

        $station->method('getId')->willReturn(1);
        $station->method('getName')->willReturn('Küche');
        $station->method('getCode')->willReturn('KITCHEN');

        $productRepository = $this->createMock(ProductRepository::class);

        $productRepository
            ->expects($this->once())
            ->method('findAvailableOrdered')
            ->willReturn([$product]);

        $categoryRepository = $this->createStub(CategoryRepository::class);

        static::getContainer()->set(ProductRepository::class, $productRepository);
        static::getContainer()->set(CategoryRepository::class, $categoryRepository);

        $client->request('GET', '/api/products');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');

        $response = json_decode(
            $client->getResponse()->getContent(),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        self::assertTrue($response['success']);
        self::assertSame(1, $response['count']);
        self::assertCount(1, $response['products']);

        self::assertSame('Pizza Margherita', $response['products'][0]['name']);
        self::assertSame('10.50', $response['products'][0]['price']);
        self::assertSame('Hauptgerichte', $response['products'][0]['category']['name']);
        self::assertSame('Küche', $response['products'][0]['station']['name']);
    }

    public function testProductsReturnsEmptyListWhenNoProductsExist(): void
    {
        $client = static::createClient();

        $productRepository = $this->createMock(ProductRepository::class);

        $productRepository
            ->expects($this->once())
            ->method('findAvailableOrdered')
            ->willReturn([]);

        static::getContainer()->set(
            ProductRepository::class,
            $productRepository
        );

        $client->request('GET', '/api/products');

        self::assertResponseIsSuccessful();

        $response = json_decode(
            $client->getResponse()->getContent(),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        self::assertTrue($response['success']);
        self::assertSame(0, $response['count']);
        self::assertSame([], $response['products']);
    }

    public function testCategoriesReturnsActiveCategoriesAsJson(): void
    {
        $client = static::createClient();

        $category = $this->createStub(Category::class);

        $category->method('getId')->willReturn(1);
        $category->method('getName')->willReturn('Getränke');
        $category->method('getDescription')->willReturn('Kalte und warme Getränke');
        $category->method('getSortOrder')->willReturn(2);

        $categoryRepository = $this->createMock(CategoryRepository::class);

        $categoryRepository
            ->expects($this->once())
            ->method('findActiveOrdered')
            ->willReturn([$category]);

        static::getContainer()->set(
            CategoryRepository::class,
            $categoryRepository
        );

        $client->request('GET', '/api/categories');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');

        $response = json_decode(
            $client->getResponse()->getContent(),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        self::assertTrue($response['success']);
        self::assertSame(1, $response['count']);
        self::assertSame('Getränke', $response['categories'][0]['name']);
        self::assertSame(
            'Kalte und warme Getränke',
            $response['categories'][0]['description']
        );
    }

    public function testCategoriesReturnsEmptyListWhenNoCategoriesExist(): void
    {
        $client = static::createClient();

        $categoryRepository = $this->createMock(CategoryRepository::class);

        $categoryRepository
            ->expects($this->once())
            ->method('findActiveOrdered')
            ->willReturn([]);

        static::getContainer()->set(
            CategoryRepository::class,
            $categoryRepository
        );

        $client->request('GET', '/api/categories');

        self::assertResponseIsSuccessful();

        $response = json_decode(
            $client->getResponse()->getContent(),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        self::assertTrue($response['success']);
        self::assertSame(0, $response['count']);
        self::assertSame([], $response['categories']);
    }
}
