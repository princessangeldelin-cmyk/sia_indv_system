<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PosIntegrationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_products_expose_category_stock_and_availability(): void
    {
        [$user, $category, $product] = $this->createStoreProduct();
        Sanctum::actingAs($user, ['catalog:read']);

        $this->getJson('/api/v1/products')
            ->assertOk()
            ->assertJsonPath('data.0.category', $category->name)
            ->assertJsonPath('data.0.category_name', $category->name)
            ->assertJsonPath('data.0.stock', 5)
            ->assertJsonPath('data.0.availability', 'available');
    }

    public function test_order_payment_and_refund_flow_updates_stock_and_sales(): void
    {
        [$user, , $product] = $this->createStoreProduct();
        Sanctum::actingAs($user, ['pos:read', 'pos:write']);

        $orderResponse = $this->postJson('/api/v1/orders', [
            'customer_name' => 'Walk-in Customer',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.items.0.quantity', 2);

        $orderId = $orderResponse->json('data.id');
        $total = $orderResponse->json('data.total_price');

        $this->postJson('/api/v1/payments', [
            'order_id' => $orderId,
            'payment_method' => 'GCash',
            'amount_paid' => $total,
        ])->assertOk()
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.payment_method', 'GCash');

        $this->assertSame(3, $product->fresh()->stock);

        $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Coffee');
        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.today_sales', $total);
        $this->getJson('/api/v1/orders')
            ->assertOk()
            ->assertJsonPath('data.0.id', $orderId);
        $this->getJson('/api/v1/transactions')
            ->assertOk()
            ->assertJsonPath('data.0.id', $orderId);
        $this->getJson('/api/v1/reports/top-products')
            ->assertOk()
            ->assertJsonPath('data.0.product_id', $product->id)
            ->assertJsonPath('data.0.quantity_sold', 2);
        $this->getJson('/api/v1/inventory-status')
            ->assertOk()
            ->assertJsonPath('data.0.stock', 3);
        $this->getJson('/api/v1/reports/sales')
            ->assertOk()
            ->assertJsonPath('data.daily_sales', $total);

        $refundResponse = $this->postJson('/api/v1/refunds', [
            'order_id' => $orderId,
            'reason' => 'Customer request',
        ])->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonStructure(['data' => ['refunded_at']]);
        $this->assertNotNull($refundResponse->json('data.refunded_at'));

        $this->assertSame(5, $product->fresh()->stock);
        $this->assertSame(0.0, (float) $this->getJson('/api/v1/reports/sales')->json('data.daily_sales'));
    }

    public function test_integration_endpoints_require_a_sanctum_token(): void
    {
        $this->getJson('/api/v1/dashboard')->assertUnauthorized();
        $this->postJson('/api/v1/orders', [])->assertUnauthorized();
    }

    public function test_login_issues_pos_abilities_to_cashiers(): void
    {
        [$user] = $this->createStoreProduct();
        $user->update(['role' => 'cashier']);

        $this->postJson('/api/v1/login', [
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'integration client',
        ])->assertCreated()
            ->assertJsonPath('data.abilities', ['catalog:read', 'pos:read', 'pos:write']);
    }

    public function test_order_cannot_use_another_tenants_product(): void
    {
        [$user] = $this->createStoreProduct();
        [, , $otherTenantProduct] = $this->createStoreProduct();
        Sanctum::actingAs($user, ['pos:write']);

        $this->postJson('/api/v1/orders', [
            'customer_name' => 'Walk-in Customer',
            'items' => [
                ['product_id' => $otherTenantProduct->id, 'quantity' => 1],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('items');
    }

    /**
     * @return array{User, Category, Product}
     */
    private function createStoreProduct(): array
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'owner',
        ]);
        $category = Category::create([
            'tenant_id' => $tenant->id,
            'name' => 'Coffee',
            'slug' => 'coffee-'.$tenant->id,
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Latte',
            'price' => 50,
            'stock' => 5,
            'track_stock' => true,
            'is_available' => true,
        ]);
        $product->tenant_id = $tenant->id;
        $product->save();

        return [$user, $category, $product];
    }
}
