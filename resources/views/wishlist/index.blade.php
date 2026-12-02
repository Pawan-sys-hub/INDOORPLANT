@extends('layouts.app')
@section('title', 'My Wishlist')

@section('content')
<div class="container py-5">
    <h1 class="section-title mb-1">❤️ My Wishlist</h1>
    <p class="text-muted mb-4">{{ $products->count() }} saved {{ Str::plural('plant', $products->count()) }}</p>

    @if($products->isEmpty())
    <div class="text-center py-5 bg-white rounded-4 shadow-sm">
        <p style="font-size:4rem" aria-hidden="true">🤍</p>
        <h2 class="h5 text-muted">Your wishlist is empty</h2>
        <p class="text-muted small">Tap the heart on any plant to save it for later.</p>
        <a href="{{ route('products.index') }}" class="btn btn-green rounded-pill mt-2">Browse Plants</a>
    </div>
    @else
    <div class="row g-3 g-md-4">
        @foreach($products as $product)
            @include('partials.product-card', ['product' => $product, 'removeOnUnwish' => true])
        @endforeach
    </div>
    @endif
</div>
@endsection
