<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Address;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('shop.demo_password')
            ?: throw new RuntimeException('Set DEMO_PASSWORD before seeding demo accounts.');

        $accounts = [
            'admin@example.com' => Role::SuperAdmin,
            'catalog@example.com' => Role::CatalogManager,
            'pricing@example.com' => Role::PricingInventoryManager,
            'orders@example.com' => Role::OrderManager,
            'support@example.com' => Role::Support,
            'customer@example.com' => null,
        ];

        foreach ($accounts as $email => $role) {
            $user = User::firstWhere('email', $email)
                ?? User::create(['name' => $role->value ?? 'Demo Customer', 'email' => $email, 'password' => $password]);

            if ($role) {
                $user->syncRoles($role->value);
            } elseif ($user->addresses()->doesntExist()) {
                Address::factory()->for($user)->create(['is_default' => true]);
            }
        }

        if (Product::query()->exists()) {
            return;
        }

        $catalog = [
            'Electronics' => ['Wireless Headphones', 'Mechanical Keyboard', 'USB-C Hub', 'Portable Speaker', '4K Monitor', 'Webcam'],
            'Home & Kitchen' => ['Ceramic Mug Set', 'Chef Knife', 'French Press', 'Cast Iron Skillet', 'Desk Lamp', 'Storage Basket'],
            'Books' => ['Clean Code Handbook', 'Database Design Guide', 'Cooking Basics', 'Travel Atlas', 'Science Fiction Anthology', 'Gardening Journal'],
            'Sports' => ['Yoga Mat', 'Adjustable Dumbbell', 'Running Bottle', 'Camping Tent', 'Cycling Helmet', 'Jump Rope'],
        ];

        $sequence = 0;

        foreach ($catalog as $categoryName => $products) {
            $category = Category::create(['name' => $categoryName, 'slug' => Str::slug($categoryName)]);

            foreach ($products as $name) {
                $sequence++;
                Product::factory()->for($category)->create([
                    'name' => $name,
                    'slug' => Str::slug($name),
                    'sku' => sprintf('DEMO-%03d', $sequence),
                    'description' => "{$name} from our {$categoryName} collection.",
                    'price_cents' => 900 + $sequence * 437,
                    'stock' => $sequence % 11 === 0 ? 0 : ($sequence % 7 === 0 ? 3 : 20 + $sequence),
                ]);
            }
        }
    }
}
