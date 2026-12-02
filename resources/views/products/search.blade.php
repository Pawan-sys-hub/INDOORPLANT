@extends('layouts.app')
@section('title', 'Search: '.$q)

@section('content')
<div class="container py-5">
    <h1 class="section-title mb-1">Search Results</h1>
    <p class="text-muted mb-4">{{ $products->total() }} {{ Str::plural('plant', $products->total()) }} found for “<strong>{{ $q }}</strong>”</p>

    @if($products->isEmpty())
    <div class="text-center py-5 bg-white rounded-4 shadow-sm">
        <p style="font-size:4rem" aria-hidden="true">🔍</p>
        <h2 class="h5 text-muted">No plants found for “{{ $q }}”</h2>
        <p class="text-muted">Try a different word, or describe what you need to our AI assistant.</p>
        <div class="d-flex gap-2 justify-content-center flex-wrap">
            <a href="{{ route('products.index') }}" class="btn btn-green rounded-pill">Browse All Plants</a>
            <button class="btn btn-outline-green rounded-pill" data-ask="I'm looking for: {{ $q }}"><i class="bi bi-stars me-1"></i>Ask Leafy</button>
        </div>
    </div>
    @else
    <div class="row g-3 g-md-4">
        @foreach($products as $product)
            @include('partials.product-card', ['product' => $product])
        @endforeach
    </div>
    <div class="mt-4 d-flex justify-content-center">{{ $products->links() }}</div>
    @endif
</div>
@endsection
