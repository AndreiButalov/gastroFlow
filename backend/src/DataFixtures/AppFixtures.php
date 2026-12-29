<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Product;
use App\Entity\RestaurantTable;
use App\Entity\Station;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        // ------------------------------------
        // 1. Test-Kellner
        // ------------------------------------

        $waiterRepository = $manager->getRepository(User::class);

        $waiter = $waiterRepository->findOneBy([
            'email' => 'waiter@gastroflow.local',
        ]);

        if (!$waiter) {
            $waiter = new User();

            $waiter
                ->setEmail('waiter@gastroflow.local')
                ->setFirstName('Test')
                ->setLastName('Waiter')
                ->setRoles(['ROLE_WAITER'])
                ->setIsActive(true)
                ->setPassword(
                    $this->passwordHasher->hashPassword(
                        $waiter,
                        'Waiter123!'
                    )
                );

            $manager->persist($waiter);
        }

        // ------------------------------------
        // 2. Restauranttisch
        // ------------------------------------

        $tableRepository = $manager->getRepository(RestaurantTable::class);

        $table = $tableRepository->findOneBy([
            'tableNumber' => '1',
        ]);

        if (!$table) {
            $table = new RestaurantTable();

            $table
                ->setTableNumber('1')
                ->setSeats(4)
                ->setIsActive(true);

            $manager->persist($table);
        }

        // ------------------------------------
        // 3. Stationen
        // ------------------------------------

        $stationRepository = $manager->getRepository(Station::class);

        $kitchen = $stationRepository->findOneBy([
            'code' => 'kitchen',
        ]);

        if (!$kitchen) {
            $kitchen = new Station();

            $kitchen
                ->setName('Küche')
                ->setCode('kitchen')
                ->setIsActive(true);

            $manager->persist($kitchen);
        }

        $bar = $stationRepository->findOneBy([
            'code' => 'bar',
        ]);

        if (!$bar) {
            $bar = new Station();

            $bar
                ->setName('Bar')
                ->setCode('bar')
                ->setIsActive(true);

            $manager->persist($bar);
        }

        // ------------------------------------
        // 4. Kategorien
        // ------------------------------------

        $categoryRepository = $manager->getRepository(Category::class);

        $foodCategory = $categoryRepository->findOneBy([
            'name' => 'Speisen',
        ]);

        if (!$foodCategory) {
            $foodCategory = new Category();

            $foodCategory
                ->setName('Speisen')
                ->setDescription('Warme und kalte Speisen')
                ->setSortOrder(1)
                ->setIsActive(true);

            $manager->persist($foodCategory);
        }

        $drinkCategory = $categoryRepository->findOneBy([
            'name' => 'Getränke',
        ]);

        if (!$drinkCategory) {
            $drinkCategory = new Category();

            $drinkCategory
                ->setName('Getränke')
                ->setDescription('Alkoholfreie Getränke')
                ->setSortOrder(2)
                ->setIsActive(true);

            $manager->persist($drinkCategory);
        }

        // ------------------------------------
        // 5. Produkte
        // ------------------------------------

        $productRepository = $manager->getRepository(Product::class);

        $products = [
            [
                'name' => 'Pizza Margherita',
                'description' => 'Tomatensauce, Mozzarella und Basilikum',
                'price' => '9.90',
                'category' => $foodCategory,
                'station' => $kitchen,
                'sortOrder' => 1,
            ],
            [
                'name' => 'Cheeseburger',
                'description' => 'Rindfleisch, Käse, Salat und Sauce',
                'price' => '12.90',
                'category' => $foodCategory,
                'station' => $kitchen,
                'sortOrder' => 2,
            ],
            [
                'name' => 'Cola 0,33 l',
                'description' => 'Cola, 0,33 Liter',
                'price' => '3.50',
                'category' => $drinkCategory,
                'station' => $bar,
                'sortOrder' => 1,
            ],
            [
                'name' => 'Wasser 0,5 l',
                'description' => 'Mineralwasser, 0,5 Liter',
                'price' => '2.80',
                'category' => $drinkCategory,
                'station' => $bar,
                'sortOrder' => 2,
            ],
        ];

        foreach ($products as $productData) {
            $product = $productRepository->findOneBy([
                'name' => $productData['name'],
            ]);

            if (!$product) {
                $product = new Product();

                $product
                    ->setName($productData['name'])
                    ->setDescription($productData['description'])
                    ->setPrice($productData['price'])
                    ->setCategory($productData['category'])
                    ->setStation($productData['station'])
                    ->setSortOrder($productData['sortOrder'])
                    ->setIsAvailable(true);

                $manager->persist($product);
            }
        }

        // ------------------------------------
        // 6. Alles speichern
        // ------------------------------------

        $manager->flush();
    }
}
