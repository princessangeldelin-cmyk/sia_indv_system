<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Cashier;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CashierCartTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_subtotal_uses_product_ids_and_quantities(): void
    {
        $tenant = Tenant::factory()->create();
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'owner']);
        $this->actingAs($owner);

        $category = Category::create([
            'name' => 'Coffee',
            'slug' => 'coffee-' . $tenant->id,
            'tenant_id' => $tenant->id,
        ]);

        $latte = Product::create([
            'name' => 'Cafe Latte',
            'category_id' => $category->id,
            'price' => 10,
            'stock' => 0,
            'track_stock' => false,
            'is_available' => true,
        ]);
        $tea = Product::create([
            'name' => 'Iced Tea',
            'category_id' => $category->id,
            'price' => 5,
            'stock' => 0,
            'track_stock' => false,
            'is_available' => true,
        ]);

        Livewire::test(Cashier::class)
            ->set('cart', [$latte->id => 2, $tea->id => 3])
            ->assertSee('₱35.00');
    }
}
