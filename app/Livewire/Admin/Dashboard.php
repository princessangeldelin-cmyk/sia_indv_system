<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Order;
use App\Models\Table;
use App\Models\WaitressCall; // Pastikan Model ini di-import
use Carbon\Carbon;

use App\Models\Product; // Import Model Product
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;

class Dashboard extends Component
{
    public function mount()
    {
        // Redirect Super Admin to their actual dashboard unless they are impersonating
        if (auth()->user()->hasRole(\App\Enums\UserRole::SUPER_ADMIN) && !session()->has('impersonator_id')) {
            return $this->redirectRoute('super-admin.dashboard', navigate: true);
        }

        if (auth()->user()->hasRole(\App\Enums\UserRole::CASHIER)) {
            return $this->redirectRoute('admin.cashier', navigate: true);
        }

        if (auth()->user()->hasRole(\App\Enums\UserRole::KITCHEN)) {
            return $this->redirectRoute('admin.kitchen', navigate: true);
        }

        if (auth()->user()->hasRole(\App\Enums\UserRole::WAITER)) {
            return $this->redirectRoute('admin.expo', navigate: true);
        }

        abort_unless(auth()->user()->hasRole(\App\Enums\UserRole::OWNER), 403);
    }

    public function render()
    {
        // 1. Today?s Revenue
        $todayRevenue = Order::whereIn('status', ['paid', 'completed'])
            ->whereDate('created_at', Carbon::today())
            ->sum('total_price');

        $todayTransactions = Order::whereIn('status', ['paid', 'completed'])
            ->whereDate('created_at', Carbon::today())
            ->count();

        // 3. Low Stock (Alert)
        $lowStockProducts = Product::where('track_stock', true)
            ->whereColumn('stock', '<=', 'min_stock')
            ->count();

        // 4. Best-selling products today
        $topProducts = OrderItem::select('product_id', DB::raw('SUM(quantity) as total_qty'))
            ->whereHas('order', function($q) {
                $q->whereDate('created_at', Carbon::today())
                  ->whereIn('status', ['paid', 'completed']);
            })
            ->groupBy('product_id')
            ->orderByDesc('total_qty')
            ->with('product')
            ->take(3)
            ->get();

        // 5. Panggilan Server
        $waitressCalls = WaitressCall::with('table')
            ->where('status', 'pending')
            ->latest()
            ->get();

        // 6. Recent transactions
        $recentOrders = Order::with('table')
            ->whereIn('status', ['paid', 'completed', 'cancelled'])
            ->latest()
            ->take(5)
            ->get();

        return view('livewire.admin.dashboard', [
            'todayRevenue' => $todayRevenue,
            'todayTransactions' => $todayTransactions,
            'lowStockCount' => $lowStockProducts,
            'topProducts' => $topProducts,
            'waitressCalls' => $waitressCalls,
            'recentOrders' => $recentOrders,
        ])->layout('components.admin-layout', ['header' => 'Dashboard']);
    }
}
