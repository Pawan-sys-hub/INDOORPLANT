@extends('layouts.app')
@section('title', 'Order '.$order->order_number)

@section('content')
@php
    $steps = array_keys(\App\Models\Order::TIMELINE);
    $idx = array_search($order->order_status, $steps);
    $fill = $idx === false ? 0 : ($idx / (count($steps) - 1)) * 80;
@endphp
<div class="container py-5">
    <a href="{{ route('profile.orders') }}" class="btn btn-outline-secondary btn-sm mb-4 rounded-pill"><i class="bi bi-arrow-left me-1"></i>Back to Orders</a>

    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <h1 class="h4 section-title mb-1">Order {{ $order->order_number }}</h1>
                <p class="text-muted small mb-0">Placed {{ $order->created_at->format('F d, Y \a\t g:i A') }}</p>
            </div>
            <div class="text-end">
                <span class="badge bg-{{ $order->status_badge }} me-1 py-2 px-3">{{ ucfirst($order->order_status) }}</span>
                <span class="badge bg-{{ $order->payment_badge }} py-2 px-3">{{ ucfirst($order->payment_status) }}</span>
            </div>
        </div>

        @if($order->isCancelled())
            <div class="alert alert-danger mt-4 mb-0"><i class="bi bi-x-circle me-1"></i>This order was cancelled.</div>
        @else
            <div class="timeline" aria-label="Order progress">
                <div class="fill" style="width:{{ $fill }}%"></div>
                @foreach(\App\Models\Order::TIMELINE as $key => [$label, $icon])
                    @php $i = array_search($key, $steps); @endphp
                    <div class="step {{ $idx !== false && $i <= $idx ? 'done' : '' }} {{ $i === $idx ? 'current' : '' }}">
                        <div class="dot"><i class="bi {{ $icon }}"></i></div>
                        <div class="label">{{ $label }}</div>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- ACTIONS --}}
        @if($order->canRetryPayment() || $order->canBeCancelledByCustomer())
        <div class="d-flex flex-wrap gap-2 mt-3 pt-3 border-top">
            @if($order->canRetryPayment())
                @if($order->payment_status === 'failed')
                <div class="w-100 small text-danger mb-1"><i class="bi bi-exclamation-circle me-1"></i>Your eSewa payment didn't go through. Retry, or switch to cash on delivery.</div>
                @endif
                <a href="{{ route('payment.esewa.initiate', $order) }}" class="btn btn-green rounded-pill"><i class="bi bi-wallet2 me-1"></i>Pay Rs. {{ number_format($order->total_amount) }} with eSewa</a>
                <form method="POST" action="{{ route('orders.switch-cod', $order) }}">
                    @csrf
                    <button class="btn btn-outline-green rounded-pill"><i class="bi bi-cash me-1"></i>Switch to Cash on Delivery</button>
                </form>
            @endif
            @if($order->canBeCancelledByCustomer())
            <form method="POST" action="{{ route('orders.cancel', $order) }}" class="ms-md-auto" onsubmit="return confirm('Cancel order {{ $order->order_number }}?')">
                @csrf
                <button class="btn btn-outline-danger rounded-pill"><i class="bi bi-x-circle me-1"></i>Cancel Order</button>
            </form>
            @endif
        </div>
        @endif
    </div>

    <div class="row g-4">
        <div class="col-md-8">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h2 class="h6 fw-bold mb-3">Items</h2>
                @foreach($order->items as $item)
                <div class="d-flex align-items-center gap-3 mb-3 pb-3 border-bottom">
                    @if($item->product)
                    <img src="{{ $item->product->image_url }}" alt="" class="rounded-3" style="width:56px;height:56px;object-fit:cover">
                    @endif
                    <div class="flex-grow-1">
                        @if($item->product)
                        <a href="{{ route('products.show', $item->product->slug) }}" class="fw-semibold text-dark text-decoration-none">{{ $item->product_name }}</a>
                        @else
                        <p class="fw-semibold mb-0">{{ $item->product_name }}</p>
                        @endif
                        <p class="text-muted small mb-0">× {{ $item->quantity }} @ Rs. {{ number_format($item->unit_price) }}</p>
                        @if($order->order_status === 'delivered' && $item->product)
                        <a href="{{ route('products.show', $item->product->slug) }}#reviews" class="small text-success"><i class="bi bi-star me-1"></i>Write a review</a>
                        @endif
                    </div>
                    <span class="fw-bold">Rs. {{ number_format($item->line_total) }}</span>
                </div>
                @endforeach
                <div class="d-flex justify-content-between small text-muted"><span>Subtotal</span><span>Rs. {{ number_format($order->subtotal) }}</span></div>
                @if($order->discount_amount > 0)
                <div class="d-flex justify-content-between small text-danger"><span>Discount</span><span>−Rs. {{ number_format($order->discount_amount) }}</span></div>
                @endif
                <div class="d-flex justify-content-between small text-muted"><span>Delivery</span><span>FREE</span></div>
                <div class="d-flex justify-content-between fw-bold fs-5 mt-2">
                    <span>Total</span><span class="text-success">Rs. {{ number_format($order->total_amount) }}</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-3">
                <h2 class="h6 fw-bold mb-3">Delivery Info</h2>
                <p class="mb-1 fw-semibold">{{ $order->full_name }}</p>
                <p class="mb-1 text-muted small"><i class="bi bi-telephone me-1"></i>{{ $order->phone }}</p>
                <p class="mb-1 text-muted small"><i class="bi bi-envelope me-1"></i>{{ $order->email }}</p>
                <p class="mb-1 text-muted small"><i class="bi bi-geo-alt me-1"></i>{{ $order->address }}</p>
                @if($order->notes)<p class="mb-1 text-muted small"><i class="bi bi-chat-left-text me-1"></i>{{ $order->notes }}</p>@endif
                <hr>
                <p class="mb-0 small"><strong>Payment:</strong> {{ $order->payment_method === 'cod' ? 'Cash on Delivery' : 'eSewa' }}</p>
                @if($order->esewa_ref_id)
                <p class="mb-0 small text-muted"><strong>eSewa Ref:</strong> {{ $order->esewa_ref_id }}</p>
                @endif
            </div>
            <div class="card border-0 rounded-4 p-4" style="background:var(--green-pale)">
                <p class="fw-semibold mb-1"><i class="bi bi-question-circle me-1"></i>Need help with this order?</p>
                <p class="small text-muted mb-2">Leafy can check its status and answer delivery questions.</p>
                <button class="btn btn-green btn-sm rounded-pill" data-ask="What is the status of my order {{ $order->order_number }}?">Ask about this order</button>
            </div>
        </div>
    </div>
</div>
@endsection
