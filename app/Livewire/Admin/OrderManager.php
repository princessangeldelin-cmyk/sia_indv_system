<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Order;
use App\Models\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderManager extends Component
{
    public $cancellationOrderId;
    public $cancellationReason = '';

    // Agar halaman otomatis refresh jika ada event broadcast (Optional)
    // Jika tidak pakai Pusher/Echo, pastikan di blade ada wire:poll
    protected $listeners = ['echo:orders,OrderCreated' => '$refresh'];

    /**
     * Update status: PENDING -> COOKING
     * Menandakan koki mulai memasak Order ini.
     */
    public function markAsCooking($orderId)
    {
        $order = Order::find($orderId);

        // Hanya bisa dimasak jika status awalnya 'pending'
        if ($order && $order->status == 'pending') {
            $order->update(['status' => 'cooking']);
            session()->flash('message', 'Order Table ' . ($order->table->name ?? 'Takeaway') . ' is being prepared.');
        }
    }

    /**
     * Update status: COOKING -> SERVED (SIAP SAJI)
     * Menandakan makanan sudah jadi dan siap Delivered.
     * PENTING: Stock berkurang di tahap ini.
     */
    public function markAsServed($orderId)
    {
        $order = DB::transaction(function () use ($orderId) {
            $order = Order::lockForUpdate()->findOrFail($orderId);
            if (!in_array($order->status, ['pending', 'cooking'], true)) {
                throw ValidationException::withMessages(['order' => 'Only active kitchen orders can be served.']);
            }

            $order->update(['status' => 'served']);
            $order->reduceStock();

            return $order->refresh();
        });

        session()->flash('message', 'Order Table ' . ($order->table->name ?? 'Takeout') . ' ready to serve; stock has been deducted.');
    }

    public function openCancellation(int $orderId): void
    {
        abort_unless(auth()->user()->hasRole('owner'), 403);
        $this->cancellationOrderId = $orderId;
        $this->cancellationReason = '';
    }

    public function cancelOrder(): void
    {
        abort_unless(auth()->user()->hasRole('owner'), 403);
        $this->validate([
            'cancellationOrderId' => ['required', 'integer'],
            'cancellationReason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        DB::transaction(function () {
            $order = Order::lockForUpdate()->findOrFail($this->cancellationOrderId);
            if (in_array($order->status, ['cancelled', 'completed'], true)) {
                throw ValidationException::withMessages(['cancellationOrderId' => 'This order cannot be cancelled.']);
            }

            $wasPaid = in_array($order->status, ['paid', 'completed'], true);
            $order->restoreStock($this->cancellationReason);
            $order->update([
                'status' => 'cancelled',
                'cancellation_reason' => $this->cancellationReason,
                'refunded_at' => $wasPaid ? now() : null,
            ]);

            if ($order->table_id && !Order::where('table_id', $order->table_id)
                ->whereIn('status', ['pending', 'cooking', 'served', 'paid'])
                ->exists()) {
                Table::whereKey($order->table_id)->update(['status' => 'empty']);
            }
        });

        $this->reset(['cancellationOrderId', 'cancellationReason']);
        session()->flash('message', 'Order cancelled. Stock movements and refund/cancellation details were recorded.');
    }

    public function render()
    {
        // Ambil Active Orders untuk tampilan Dapur
        // Kita hanya ambil status: Pending (Baru) & Cooking (Dimasak)
        // Status 'served' biasanya sudah hilang dari layar koki, tapi jika ingin tetap ditampilkan, biarkan array-nya.
        $orders = Order::with(['table', 'items.product'])
            ->whereIn('status', ['pending', 'cooking', 'served'])
            ->orderBy('created_at', 'asc') // Urutkan dari yang paling lama antri (FIFO)
            ->get();

        return view('livewire.admin.order-manager', [
            'orders' => $orders
        ])->layout('components.admin-layout', ['header' => 'Kitchen Display System (KDS)']);
    }
}
