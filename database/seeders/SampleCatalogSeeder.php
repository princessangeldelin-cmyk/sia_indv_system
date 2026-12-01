<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SampleCatalogSeeder extends Seeder
{
    private const CATALOG = [
        'Coffee' => [
            ['Espresso', 'A double shot of rich, freshly pulled espresso.', 65],
            ['Americano', 'Espresso topped with hot water.', 95],
            ['Cappuccino', 'Espresso with steamed milk and a smooth layer of foam.', 135],
            ['Cafe Latte', 'Espresso blended with silky steamed milk.', 145],
            ['Vanilla Latte', 'Cafe latte finished with vanilla syrup.', 160],
            ['Caramel Macchiato', 'Espresso, steamed milk, and caramel drizzle.', 175],
            ['Spanish Latte', 'Espresso with creamy milk and a hint of sweetness.', 160],
        ],
        'Tea & Refreshers' => [
            ['Matcha Latte', 'Earthy matcha whisked with creamy milk.', 165],
            ['Classic Milk Tea', 'Black tea with milk and chewy tapioca pearls.', 135],
            ['Lemon Iced Tea', 'Refreshing black tea with a bright lemon finish.', 95],
            ['Strawberry Lemonade', 'House lemonade with sweet strawberry.', 125],
        ],
        'Bakery & Snacks' => [
            ['Butter Croissant', 'Flaky, golden pastry baked fresh.', 95],
            ['Chocolate Muffin', 'Soft chocolate muffin with chocolate chips.', 85],
            ['Blueberry Cheesecake', 'Creamy cheesecake with blueberry topping.', 165],
            ['Club Sandwich', 'Toasted sandwich with chicken, egg, lettuce, and tomato.', 195],
            ['French Fries', 'Crispy golden fries served with house dip.', 125],
        ],
    ];

    public function run(): void
    {
        $tenants = Tenant::query()->orderBy('id')->get();

        if ($tenants->isEmpty()) {
            $this->command?->info('No store accounts found. Register a store, then run the seeder again to add sample products.');
            return;
        }

        $createdProducts = 0;
        $seededTenants = 0;

        foreach ($tenants as $tenant) {
            if (Product::withoutGlobalScopes()->where('tenant_id', $tenant->id)->exists()) {
                continue;
            }

            DB::transaction(function () use ($tenant, &$createdProducts, &$seededTenants): void {
                foreach (self::CATALOG as $categoryName => $products) {
                    $category = Category::withoutGlobalScopes()->firstOrCreate(
                        [
                            'tenant_id' => $tenant->id,
                            'name' => $categoryName,
                        ],
                        [
                            'slug' => Str::slug($categoryName) . '-' . $tenant->id,
                            'is_active' => true,
                        ],
                    );

                    foreach ($products as [$name, $description, $price]) {
                        $product = new Product([
                            'name' => $name,
                            'description' => $description,
                            'price' => $price,
                            'category_id' => $category->id,
                            'stock' => 0,
                            'min_stock' => 5,
                            'track_stock' => false,
                            'is_available' => true,
                        ]);
                        $product->tenant_id = $tenant->id;
                        $product->save();
                        $createdProducts++;
                    }
                }

                $seededTenants++;
            });
        }

        if ($createdProducts === 0) {
            $this->command?->info('No empty store catalogs found. Existing products were left unchanged.');
            return;
        }

        $this->command?->info("Added {$createdProducts} sample products across {$seededTenants} empty store catalog(s).");
    }
}
