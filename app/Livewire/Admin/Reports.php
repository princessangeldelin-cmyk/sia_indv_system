<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\OrdersExport;
use Barryvdh\DomPDF\Facade\Pdf;

class Reports extends Component
{
    public $summary = [];
    public $topProducts = [];
    public $chartLabels = [];
    public $chartValues = [];
    public $salesByCategory = [];
    public $salesByCashier = [];
    public $salesByPayment = [];
    
    // Filter Date Range
    public $startDate;
    public $endDate;

    public function mount()
    {
        $this->startDate = Carbon::now()->startOfMonth()->format('Y-m-d');
        $this->endDate = Carbon::now()->endOfMonth()->format('Y-m-d');
        
        $this->loadSummary();
        $this->loadChartData();
        $this->loadTopProducts();
    }

    public function updatedStartDate() { $this->validatePeriod(); $this->refreshData(); }
    public function updatedEndDate() { $this->validatePeriod(); $this->refreshData(); }

    public function setPeriod(string $period): void
    {
        $today = Carbon::today();
        $this->endDate = $today->format('Y-m-d');
        $this->startDate = match ($period) {
            'day' => $today->format('Y-m-d'),
            'week' => $today->copy()->startOfWeek()->format('Y-m-d'),
            'month' => $today->copy()->startOfMonth()->format('Y-m-d'),
            default => throw \Illuminate\Validation\ValidationException::withMessages([
                'period' => 'Select a valid report period.',
            ]),
        };
        $this->refreshData();
    }

    public function refreshData()
    {
        $this->loadSummary();
        $this->loadChartData();
        $this->loadTopProducts();
    }

    public function exportExcel()
    {
        $this->validatePeriod();
        return Excel::download(new OrdersExport($this->startDate, $this->endDate), 'Sales_Report_' . date('Y-m-d') . '.xlsx');
    }

    public function exportPdf()
    {
        $this->validatePeriod();
        $orders = Order::with(['items.product', 'table'])
            ->whereIn('status', ['paid', 'completed'])
            ->whereDate('created_at', '>=', $this->startDate)
            ->whereDate('created_at', '<=', $this->endDate)
            ->get();

        $pdf = Pdf::loadView('pdf.sales_report', [
            'orders' => $orders,
            'startDate' => $this->startDate,
            'endDate' => $this->endDate,
            'totalRevenue' => $orders->sum('total_price')
        ]);

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, 'Sales_Report_' . date('Y-m-d') . '.pdf');
    }

    public function loadSummary()
    {
        // 1. Omzet Total (Dalam Range)
        $totalRevenue = Order::whereIn('status', ['paid', 'completed'])
            ->whereDate('created_at', '>=', $this->startDate)
            ->whereDate('created_at', '<=', $this->endDate)
            ->sum('total_price');

        // 2. Total Orders (Dalam Range)
        $totalOrders = Order::whereIn('status', ['paid', 'completed'])
            ->whereDate('created_at', '>=', $this->startDate)
            ->whereDate('created_at', '<=', $this->endDate)
            ->count();
            
        // 3. Rata-rata per Order
        $avgOrder = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;

        $this->summary = [
            'total_revenue' => $totalRevenue,
            'total_orders' => $totalOrders,
            'avg_order' => $avgOrder
        ];

        $salesQuery = Order::query()
            ->whereIn('status', ['paid', 'completed'])
            ->whereDate('created_at', '>=', $this->startDate)
            ->whereDate('created_at', '<=', $this->endDate);

        $this->salesByPayment = (clone $salesQuery)
            ->select('payment_method', DB::raw('COUNT(*) as total_orders'), DB::raw('SUM(total_price) as total_sales'))
            ->groupBy('payment_method')
            ->orderByDesc('total_sales')
            ->get();

        $this->salesByCashier = (clone $salesQuery)
            ->select('cashier_id', DB::raw('COUNT(*) as total_orders'), DB::raw('SUM(total_price) as total_sales'))
            ->with('cashier')
            ->groupBy('cashier_id')
            ->orderByDesc('total_sales')
            ->get();

        $this->salesByCategory = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->whereIn('orders.status', ['paid', 'completed'])
            ->whereDate('orders.created_at', '>=', $this->startDate)
            ->whereDate('orders.created_at', '<=', $this->endDate)
            ->where('orders.tenant_id', auth()->user()->tenant_id)
            ->select(
                DB::raw("COALESCE(categories.name, 'Uncategorized') as category_name"),
                DB::raw('SUM(order_items.quantity) as total_qty'),
                DB::raw('SUM(order_items.quantity * order_items.price) as total_sales')
            )
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('total_sales')
            ->get();
    }

    public function loadChartData()
    {
        // Ambil data dalam range tanggal
        $data = Order::select(
            DB::raw('DATE(created_at) as date'),
            DB::raw('SUM(total_price) as total')
        )
            ->whereIn('status', ['paid', 'completed'])
            ->whereDate('created_at', '>=', $this->startDate)
            ->whereDate('created_at', '<=', $this->endDate)
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get();

        $this->chartLabels = $data->pluck('date')->map(fn($d) => Carbon::parse($d)->format('d M'))->toArray();
        $this->chartValues = $data->pluck('total')->toArray();
    }

    public function loadTopProducts()
    {
        $this->topProducts = OrderItem::select('product_id', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(quantity * price) as total_sales'))
            ->whereHas('order', function ($q) {
                $q->whereIn('status', ['paid', 'completed'])
                  ->whereDate('created_at', '>=', $this->startDate)
                  ->whereDate('created_at', '<=', $this->endDate);
            })
            ->groupBy('product_id')
            ->orderByDesc('total_qty')
            ->with('product')
            ->take(5)
            ->get();
    }

    public function render()
    {
        return view('livewire.admin.reports')
            ->layout('components.admin-layout', ['header' => 'Reports & Analytics']);
    }

    private function validatePeriod(): void
    {
        $this->validate([
            'startDate' => ['required', 'date'],
            'endDate' => ['required', 'date', 'after_or_equal:startDate'],
        ]);
    }
}
