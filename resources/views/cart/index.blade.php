@extends('layouts.app')
@section('title', 'Shopping Cart')

@section('content')
<div class="container py-5">
    <h1 class="section-title mb-4">🛒 Shopping Cart</h1>

    @if(!$cart || $cart->items->isEmpty())
    <div class="text-center py-5 bg-white rounded-4 shadow-sm">
        <p style="font-size:5rem" aria-hidden="true">🌱</p>
        <h2 class="h4 text-muted mb-3">Your cart is empty</h2>
        <p class="text-muted">Add some beautiful plants to get started!</p>
        <div class="d-flex gap-2 justify-content-center flex-wrap">
            <a href="{{ route('products.index') }}" class="btn btn-green btn-lg rounded-pill px-4">Shop Plants</a>
            <a href="{{ route('ai.finder') }}" class="btn btn-outline-green btn-lg rounded-pill px-4"><i class="bi bi-stars me-1"></i>Find My Plant</a>
        </div>
    </div>
    @else
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-0">
                    @foreach($cart->items as $item)
                    <div class="d-flex flex-wrap flex-md-nowrap align-items-center gap-3 p-3 p-md-4 {{ !$loop->last ? 'border-bottom' : '' }}">
                        <a href="{{ route('products.show', $item->product->slug) }}">
                            <img src="{{ $item->product->image_url }}" class="rounded-3" style="width:88px;height:88px;object-fit:cover" alt="{{ $item->product->name }}">
                        </a>
                        <div class="flex-grow-1" style="min-width:160px">
                            <a href="{{ route('products.show', $item->product->slug) }}" class="fw-semibold text-dark text-decoration-none">{{ $item->product->name }}</a>
                            <p class="text-muted small mb-1">{{ $item->product->category->name }}</p>
                            <p class="mb-0 small">
                                <span class="text-success fw-bold">Rs. {{ number_format($item->product->effective_price) }}</span>
                                @if($item->product->is_on_sale)<span class="text-decoration-line-through text-muted ms-1">Rs. {{ number_format($item->product->price) }}</span>@endif
                                each
                            </p>
                            @if($item->product->stock_quantity < 5)<p class="small text-warning mb-0">Only {{ $item->product->stock_quantity }} left</p>@endif
                        </div>
                        <div class="d-flex align-items-center gap-3 ms-auto">
                            <form method="POST" action="{{ route('cart.update', $item) }}" class="cart-qty">
                                @csrf @method('PATCH')
                                <div class="input-group input-group-sm" style="width:116px">
                                    <button type="button" class="btn btn-outline-secondary" data-step="-1" aria-label="Decrease quantity" @disabled($item->quantity <= 1)>−</button>
                                    <input type="number" name="quantity" class="form-control text-center" value="{{ $item->quantity }}" min="1" max="{{ $item->product->stock_quantity }}" aria-label="Quantity for {{ $item->product->name }}">
                                    <button type="button" class="btn btn-outline-secondary" data-step="1" aria-label="Increase quantity" @disabled($item->quantity >= $item->product->stock_quantity)>+</button>
                                </div>
                            </form>
                            <p class="fw-bold mb-0 text-end" style="min-width:90px">Rs. {{ number_format($item->line_total) }}</p>
                            <form method="POST" action="{{ route('cart.remove', $item) }}" onsubmit="return confirm('Remove {{ addslashes($item->product->name) }} from your cart?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="Remove {{ $item->product->name }}"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            <a href="{{ route('products.index') }}" class="btn btn-link text-success mt-2 ps-0"><i class="bi bi-arrow-left me-1"></i>Continue shopping</a>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 position-sticky" style="top:110px">
                <h2 class="h5 fw-bold mb-3">Order Summary</h2>
                <div class="d-flex justify-content-between mb-2"><span>Subtotal ({{ $cart->total_items }} items)</span><span>Rs. {{ number_format($subtotal) }}</span></div>
                @if($discountPct > 0)
                <div class="d-flex justify-content-between text-danger mb-2"><span>Store discount ({{ $discountPct }}%)</span><span>−Rs. {{ number_format($discount) }}</span></div>
                @endif
                <div class="d-flex justify-content-between mb-2"><span>Delivery</span><span class="text-success fw-semibold">FREE</span></div>
                <hr>
                <div class="d-flex justify-content-between fw-bold fs-5 mb-4"><span>Total</span><span class="text-success">Rs. {{ number_format($total) }}</span></div>
                <a href="{{ route('checkout.index') }}" class="btn btn-green w-100 btn-lg rounded-pill">Proceed to Checkout <i class="bi bi-arrow-right"></i></a>
                <p class="small text-muted text-center mt-3 mb-0"><i class="bi bi-shield-lock me-1"></i>Secure checkout · eSewa or Cash on Delivery</p>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection

@section('scripts')
<script>
document.querySelectorAll('form.cart-qty').forEach(form => {
    const input = form.querySelector('input[name=quantity]');
    form.querySelectorAll('[data-step]').forEach(btn => btn.addEventListener('click', () => {
        const v = Math.min(Math.max((parseInt(input.value) || 1) + parseInt(btn.dataset.step), 1), parseInt(input.max));
        if (v !== parseInt(input.value)) { input.value = v; form.submit(); }
    }));
    input.addEventListener('change', () => form.submit());
});
</script>
@endsection
