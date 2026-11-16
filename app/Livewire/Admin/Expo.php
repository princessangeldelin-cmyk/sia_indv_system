<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Order;

class Expo extends Component
{
    // Agar update otomatis jika ada event broadcast dari Dapur
    protected $listeners = ['echo:kitchen,OrderCreated' => '$refresh']; 
    // Note: Idealnya ada event khusus 'OrderServed', tapi refresh global juga oke untuk MVP.

    public function markAsCompleted($orderId)
    {
        $order = Order::find($orderId);
        if ($order && $order->status == 'served') {
            $order->update(['status' => 'completed']);
            session()->flash('message', 'Order for table ' . ($order->table->name ?? '?') . ' has been delivered.');
        }
    }

    public function render()
    {
        // Retrieve orders with a 'served' status.
        $readyOrders = Order::with(['table', 'items.product'])
            ->where('status', 'served')
            ->orderBy('updated_at', 'asc') // FIFO: Deliver the first completed order first.
            ->get();

        return view('livewire.admin.expo', [
            'orders' => $readyOrders
        ])->layout('components.admin-layout', ['header' => 'Order Handoff']);
    }
}