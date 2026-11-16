<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Order;
use App\Models\Table;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransactionHistory extends Component
{
    use WithPagination;

    public $dateFilter; // Variabel tanggal khusus file ini
    public $cashierFilter = '';
    public $cancellationOrderId;
    public $cancellationReason = '';

    public function mount()
    {
        // Default tanggal Today
        $this->dateFilter = Carbon::now()->format('Y-m-d');
    }

    public function updatingDateFilter(): void
    {
        $this->resetPage();
    }

    public function updatingCashierFilter(): void
    {
        $this->resetPage();
    }

    public function updatedDateFilter(): void
    {
        $this->validateOnly('dateFilter', ['dateFilter' => ['required', 'date']]);
    }

    public function render()
    {
        $query = Order::with(['table', 'cashier'])
            ->whereIn('status', ['paid', 'completed', 'cancelled'])
            ->whereDate('created_at', $this->dateFilter);

        if ($this->cashierFilter !== '') {
            $query->where('cashier_id', $this->cashierFilter);
        }

        $successfulOrders = (clone $query)->whereIn('status', ['paid', 'completed']);
        $totalRevenue = (clone $successfulOrders)->sum('total_price');
        $totalTransactions = (clone $successfulOrders)->count();

        $orders = (clone $query)
            ->latest()
            ->paginate(10);

        return view('livewire.admin.transaction-history', [
            'orders' => $orders,
            'totalRevenue' => $totalRevenue,
            'totalTransactions' => $totalTransactions,
            'cashiers' => User::where('tenant_id', auth()->user()->tenant_id)
                ->where('role', 'cashier')
                ->orderBy('name')
                ->get(),
        ])->layout('components.admin-layout');
    }

    // --- LOGIKA EXPORT CSV (REQUIRED ADA) ---
    public function exportCsv()
    {
        $orders = $this->filteredOrders()->latest()->get();

        $fileName = 'Daily_Report_' . $this->dateFilter . '.csv';

        return response()->streamDownload(function () use ($orders) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['ID', 'Time', 'Customer', 'Table', 'Cashier ID', 'Payment Method', 'Total', 'Status', 'Refunded At', 'Cancellation Reason']);

            foreach ($orders as $order) {
                fputcsv($file, [
                    '#' . $order->id,
                    $order->created_at->format('H:i'),
                    $order->customer_name,
                    $order->table->name ?? 'Takeaway',
                    $order->cashier_id,
                    $order->payment_method,
                    $order->total_price,
                    strtoupper($order->status),
                    $order->refunded_at?->format('Y-m-d H:i:s'),
                    $order->cancellation_reason,
                ]);
            }
            fclose($file);
        }, $fileName);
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
            if (!in_array($order->status, ['paid', 'completed'], true)) {
                throw ValidationException::withMessages([
                    'cancellationOrderId' => 'Only a paid transaction can be recorded as refunded.',
                ]);
            }

            $order->restoreStock($this->cancellationReason);
            $order->update([
                'status' => 'cancelled',
                'cancellation_reason' => $this->cancellationReason,
                'refunded_at' => now(),
            ]);

            if ($order->table_id && !Order::where('table_id', $order->table_id)
                ->whereIn('status', ['pending', 'cooking', 'served', 'paid'])
                ->exists()) {
                Table::whereKey($order->table_id)->update(['status' => 'empty']);
            }
        });

        $this->reset(['cancellationOrderId', 'cancellationReason']);
        session()->flash('success', 'Refund/cancellation recorded and stock restored.');
    }

    private function filteredOrders()
    {
        return Order::with(['table', 'cashier'])
            ->whereIn('status', ['paid', 'completed', 'cancelled'])
            ->whereDate('created_at', $this->dateFilter)
            ->when($this->cashierFilter !== '', fn ($query) => $query->where('cashier_id', $this->cashierFilter));
    }
}
