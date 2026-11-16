<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Order;

class OrderList extends Component
{
    // Update status Order
    public function updateStatus($orderId, $status)
    {
        $order = Order::findOrFail($orderId);
        $order->update(['status' => $status]);

        // Jika Status 'paid' (Complete), mungkin kita mau Delete dari view ini atau tandai arsip
        if ($status == 'paid') {
            session()->flash('message', 'Order Table ' . $order->table->name . ' completed and paid!');
        }
    }

    // Delete Order (misal cancel/ghost order)
    public function deleteOrder($orderId)
    {
        $order = Order::findOrFail($orderId);
        $order->items()->delete(); // Delete item dulu
        $order->delete();
    }

    public function render()
    {
        // Ambil order yang statusnya BUKAN 'paid' (atau sesuaikan kebutuhan)
        // Kita urutkan dari yang terlama (Pending) biar diproses duluan
        $orders = Order::with(['table', 'items.product'])
            ->where('status', '!=', 'paid')
            ->orderBy('created_at', 'asc')
            ->get();

        return view('livewire.admin.order-list', [
            'orders' => $orders
        ])->layout('components.admin-layout', ['header' => 'Incoming Orders (Kitchen)']);
    }
}
