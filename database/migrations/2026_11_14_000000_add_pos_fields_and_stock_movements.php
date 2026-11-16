<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('track_stock')->default(false)->after('stock');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->uuid('pos_reference')->nullable()->unique()->after('payment_token');
            $table->uuid('checkout_reference')->nullable()->unique()->after('pos_reference');
            $table->string('order_type')->default('dine_in')->after('table_id');
            $table->foreignId('cashier_id')->nullable()->after('order_type')->constrained('users')->nullOnDelete();
            $table->decimal('amount_tendered', 15, 2)->default(0)->after('payment_method');
            $table->decimal('change_due', 15, 2)->default(0)->after('amount_tendered');
            $table->text('cancellation_reason')->nullable()->after('change_due');
            $table->timestamp('refunded_at')->nullable()->after('cancellation_reason');
            $table->boolean('stock_restored')->default(false)->after('stock_reduced');
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('ingredient_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            $table->decimal('quantity', 12, 3);
            $table->decimal('stock_before', 12, 3);
            $table->decimal('stock_after', 12, 3);
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['cashier_id']);
            $table->dropUnique(['pos_reference']);
            $table->dropColumn([
                'pos_reference',
                'checkout_reference',
                'order_type',
                'cashier_id',
                'amount_tendered',
                'change_due',
                'cancellation_reason',
                'refunded_at',
                'stock_restored',
            ]);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('track_stock');
        });
    }
};
