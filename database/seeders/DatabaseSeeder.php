<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@smartcafe.test'],
            [
                'name' => 'Admin Smart Cafe',
                'role' => User::ROLE_ADMIN,
                'password' => 'password',
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'pengguna@smartcafe.test'],
            [
                'name' => 'Pengguna Smart Cafe',
                'role' => User::ROLE_PENGGUNA,
                'password' => 'password',
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'dapur@smartcafe.test'],
            [
                'name' => 'Dapur Smart Cafe',
                'role' => User::ROLE_DAPUR,
                'password' => 'password',
            ],
        );

        $categories = collect(['Coffee', 'Non Coffee', 'Food'])
            ->mapWithKeys(fn (string $name): array => [
                $name => Category::query()->firstOrCreate(['name' => $name]),
            ]);

        $menus = [
            [
                'category' => 'Coffee',
                'name' => 'Es Kopi Susu',
                'description' => 'Espresso, susu segar, dan gula aren.',
                'price' => 22000,
                'stock' => 30,
            ],
            [
                'category' => 'Coffee',
                'name' => 'Americano',
                'description' => 'Espresso dengan air panas, ringan dan bersih.',
                'price' => 18000,
                'stock' => 25,
            ],
            [
                'category' => 'Non Coffee',
                'name' => 'Matcha Latte',
                'description' => 'Matcha premium dengan susu segar.',
                'price' => 26000,
                'stock' => 20,
            ],
            [
                'category' => 'Non Coffee',
                'name' => 'Lemon Tea',
                'description' => 'Teh lemon dingin yang segar.',
                'price' => 16000,
                'stock' => 35,
            ],
            [
                'category' => 'Food',
                'name' => 'Chicken Rice Bowl',
                'description' => 'Nasi hangat dengan ayam saus spesial.',
                'price' => 32000,
                'stock' => 18,
            ],
            [
                'category' => 'Food',
                'name' => 'French Fries',
                'description' => 'Kentang goreng renyah dengan saus.',
                'price' => 20000,
                'stock' => 28,
            ],
        ];

        foreach ($menus as $menu) {
            Menu::query()->updateOrCreate(
                ['name' => $menu['name']],
                [
                    'category_id' => $categories[$menu['category']]->id,
                    'description' => $menu['description'],
                    'price' => $menu['price'],
                    'stock' => $menu['stock'],
                    'is_available' => true,
                    'image' => null,
                ],
            );
        }
    }
}
