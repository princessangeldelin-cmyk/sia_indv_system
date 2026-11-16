<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Order extends Model
{
    use HasFactory, \App\Traits\BelongsToTenant;

    protected $guarded = [];

    /**
     * Order line items.
     */
    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * The table assigned to the order.
     */
    public function table()
    {
        return $this->belongsTo(Table::class);
    }

    public function cashier()
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    /**
     * --- LOGIKA PENGURANGAN STOK OTOMATIS ---
     * Fungsi ini dipanggil saat status pesanan berubah jadi 'Served' atau 'Paid'.
     */
    public function reduceStock()
    {
        DB::transaction(function () {
            $order = static::query()->lockForUpdate()->findOrFail($this->getKey());
            if ($order->stock_restored) {
                throw ValidationException::withMessages([
                    'order' => 'Stock was already restored for this cancelled order.',
                ]);
            }
            if ($order->stock_reduced) {
                return;
            }

            $items = $order->items()->with('product.ingredients')->get();

            foreach ($items as $item) {
                $product = Product::query()->lockForUpdate()->find($item->product_id);
                if (!$product) {
                    continue;
                }

                if ($product->track_stock) {
                    if ($product->stock < $item->quantity) {
                        throw ValidationException::withMessages([
                            'cart' => "Insufficient stock for {$product->name}.",
                        ]);
                    }

                    $before = $product->stock;
                    $product->decrement('stock', $item->quantity);
                    StockMovement::create([
                        'tenant_id' => $order->tenant_id,
                        'product_id' => $product->id,
                        'order_id' => $order->id,
                        'user_id' => auth()->id(),
                        'type' => 'sale',
                        'quantity' => $item->quantity,
                        'stock_before' => $before,
                        'stock_after' => $before - $item->quantity,
                        'note' => "Sale for order #{$order->id}",
                    ]);
                }

                foreach ($product->ingredients()->lockForUpdate()->get() as $ingredient) {
                    $neededQty = $item->quantity * $ingredient->pivot->quantity;
                    $before = $ingredient->stock;
                    $ingredient->decrement('stock', $neededQty);
                    StockMovement::create([
                        'tenant_id' => $order->tenant_id,
                        'ingredient_id' => $ingredient->id,
                        'order_id' => $order->id,
                        'user_id' => auth()->id(),
                        'type' => 'sale',
                        'quantity' => $neededQty,
                        'stock_before' => $before,
                        'stock_after' => $before - $neededQty,
                        'note' => "Recipe usage for order #{$order->id}",
                    ]);
                }
            }

            $order->update(['stock_reduced' => true]);
        });

        $this->refresh();
    }

    public function restoreStock(string $reason): void
    {
        DB::transaction(function () use ($reason) {
            $order = static::query()->lockForUpdate()->findOrFail($this->getKey());
            if ($order->stock_restored) {
                return;
            }

            if ($order->stock_reduced) {
                $movementType = $order->status === 'paid' || $order->status === 'completed' ? 'refund' : 'restock';

                foreach ($order->items()->with('product')->get() as $item) {
                    $product = Product::query()->lockForUpdate()->find($item->product_id);
                    if (!$product) {
                        continue;
                    }

                    if ($product->track_stock) {
                        $before = $product->stock;
                        $product->increment('stock', $item->quantity);
                        StockMovement::create([
                            'tenant_id' => $order->tenant_id,
                            'product_id' => $product->id,
                            'order_id' => $order->id,
                            'user_id' => auth()->id(),
                            'type' => $movementType,
                            'quantity' => $item->quantity,
                            'stock_before' => $before,
                            'stock_after' => $before + $item->quantity,
                            'note' => $reason,
                        ]);
                    }

                    foreach ($product->ingredients()->lockForUpdate()->get() as $ingredient) {
                        $quantity = $item->quantity * $ingredient->pivot->quantity;
                        $before = $ingredient->stock;
                        $ingredient->increment('stock', $quantity);
                        StockMovement::create([
                            'tenant_id' => $order->tenant_id,
                            'ingredient_id' => $ingredient->id,
                            'order_id' => $order->id,
                            'user_id' => auth()->id(),
                            'type' => $movementType,
                            'quantity' => $quantity,
                            'stock_before' => $before,
                            'stock_after' => $before + $quantity,
                            'note' => $reason,
                        ]);
                    }
                }
            }

            $order->update(['stock_restored' => true]);
        });

        $this->refresh();
    }
    public function getWhatsappUrlAttribute()
    {
        $storeName = \App\Models\Setting::value('store_name', 'LaraCarte Resto');
        $date = $this->created_at->format('d M Y H:i');

        $message = "*DIGITAL RECEIPT - {$storeName}*\n";
        $message .= "--------------------------------\n";
        $message .= "Order ID: #{$this->id}\n";
        $message .= "Date: {$date}\n";
        $message .= "Table: " . ($this->table->name ?? 'Takeout') . "\n";
        $message .= "--------------------------------\n";

        foreach ($this->items as $item) {
            $message .= "{$item->quantity}x {$item->product->name} (" . number_format($item->price, 0, ',', '.') . ")\n";
            // Add selected variants here if receipt details need to include them.
        }

        $message .= "--------------------------------\n";
        $message .= "Total: IDR " . number_format($this->total_price, 0, ',', '.') . "\n";
        $message .= "Status: " . strtoupper($this->payment_method) . " ({$this->status})\n";
        $message .= "--------------------------------\n";
        $message .= "Thank you for visiting!\n";
        $message .= url('/');

        return "https://wa.me/?text=" . urlencode($message);
    }
}
