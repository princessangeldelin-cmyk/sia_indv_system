<div>
    {{-- Header Toko --}}
    <div class="text-center mb-4">
        @if($logo)
            <img src="{{ asset('storage/' . $logo) }}" style="width: 50px; height: auto; margin: 0 auto 5px; filter: grayscale(100%);" alt="Logo">
        @endif
        <h1 class="font-bold uppercase" style="font-size: 16px;">{{ $storeName }}</h1>
        <p style="font-size: 10px;">{{ $storeAddress }}</p>
    </div>

    {{-- Info Order --}}
    <div class="border-b pb-2 mb-2" style="font-size: 10px;">
        <div class="flex">
            <span>Order ID:</span>
            <span>#{{ $order->id }}</span>
        </div>
        <div class="flex">
            <span>Table:</span>
            <span>{{ $order->table->name ?? 'Takeout' }}</span>
        </div>
        <div class="flex">
            <span>Date:</span>
            <span>{{ $order->created_at->format('d/m/Y H:i') }}</span>
        </div>
        <div class="flex">
            <span>Cashier:</span>
            <span>{{ $order->cashier?->name ?? 'Online' }}</span>
        </div>
    </div>

    {{-- List Item --}}
    <div class="mb-2">
        @foreach($order->items as $item)
        <div class="mb-1">
            <div class="font-bold">{{ $item->product->name }}</div>
            @if($item->selectedVariants->isNotEmpty())
                <div class="text-[8px] italic pl-2">
                    + {{ $item->selectedVariants->pluck('option_name')->join(', ') }}
                </div>
            @endif
            <div class="flex">
                <span>{{ $item->quantity }} x ₱{{ number_format($item->price, 2) }}</span>
                <span>₱{{ number_format($item->quantity * $item->price, 2) }}</span>
            </div>
        </div>
        @endforeach
    </div>

    {{-- Total & Rincian --}}
    <div class="border-t border-b py-2 my-2">
        <div class="flex">
            <span>Subtotal</span>
            <span>₱{{ number_format($order->subtotal, 2) }}</span>
        </div>
        @if($order->discount_amount > 0)
        <div class="flex">
            <span>Discount</span>
            <span>-₱{{ number_format($order->discount_amount, 2) }}</span>
        </div>
        @endif
        @if($order->service_charge > 0)
        <div class="flex">
            <span>Service</span>
            <span>₱{{ number_format($order->service_charge, 2) }}</span>
        </div>
        @endif
        @if($order->tax_amount > 0)
        <div class="flex">
            <span>Tax</span>
            <span>₱{{ number_format($order->tax_amount, 2) }}</span>
        </div>
        @endif
        <div class="flex font-bold" style="font-size: 14px; margin-top: 5px;">
            <span>TOTAL</span>
            <span>₱{{ number_format($order->total_price, 2) }}</span>
        </div>
        @if($order->amount_tendered > 0)
        <div class="flex">
            <span>Paid ({{ strtoupper($order->payment_method) }})</span>
            <span>₱{{ number_format($order->amount_tendered, 2) }}</span>
        </div>
        @endif
        @if($order->change_due > 0)
        <div class="flex">
            <span>Change</span>
            <span>₱{{ number_format($order->change_due, 2) }}</span>
        </div>
        @endif
    </div>

    {{-- Footer --}}
    <div class="text-center mt-4">
        <p>Thank you</p>
        <p style="font-size: 10px;">Please Datang Back</p>
        <br>
        <p style="font-size: 8px;">Powered by LaraCarte</p>
    </div>
</div>