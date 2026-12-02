@extends('layouts.app')
@section('title', $currentCategory ? $currentCategory->name . ' Plants' : 'Shop All Plants')
@section('meta_description', 'Shop ' . ($currentCategory->name ?? 'indoor') . ' plants online in Kathmandu. Free delivery in Kathmandu Valley, eSewa and Cash on Delivery.')

@section('content')
@php
    $active = collect([
        'category' => $currentCategory?->name,
        'difficulty' => request('difficulty') ? request('difficulty') . ' care' : null,
        'light' => request('light') ? request('light') . ' light' : null,
        'min_price' => request('min_price') ? 'From Rs. ' . request('min_price') : null,
        'max_price' => request('max_price') ? 'Up to Rs. ' . request('max_price') : null,
        'in_stock' => request()->boolean('in_stock') ? 'In stock' : null,
        'on_sale' => request()->boolean('on_sale') ? 'On sale' : null,
    ])->filter();
@endphp
<div class="container py-5">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
            <li class="breadcrumb-item {{ $currentCategory ? '' : 'active' }}">@if($currentCategory)<a href="{{ route('products.index') }}">Shop</a>@else Shop @endif</li>
            @if($currentCategory)<li class="breadcrumb-item active">{{ $currentCategory->name }}</li>@endif
        </ol>
    </nav>

    <div class="row g-4">
        {{-- SIDEBAR FILTERS (offcanvas on mobile) --}}
        <div class="col-lg-3">
            <div class="offcanvas-lg offcanvas-start" tabindex="-1" id="filters" aria-labelledby="filtersLabel">
                <div class="offcanvas-header">
                    <h5 class="offcanvas-title fw-bold" id="filtersLabel">Filters</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#filters" aria-label="Close"></button>
                </div>
                <div class="offcanvas-body p-0 d-block">
                    <form action="{{ route('products.index') }}" method="GET" class="card border-0 shadow-sm rounded-4 p-4 w-100" id="filterForm">
                        <input type="hidden" name="sort" value="{{ $sort }}">
                        <h2 class="h6 fw-bold mb-3 d-none d-lg-block"><i class="bi bi-funnel me-2 text-success"></i>Filters</h2>

                        <fieldset class="mb-3">
                            <legend class="fw-semibold small text-uppercase text-muted mb-2" style="font-size:.75rem">Category</legend>
                            <div class="form-check mb-1">
                                <input class="form-check-input" type="radio" name="category" id="cat_all" value="" @checked(!request('category'))>
                                <label class="form-check-label" for="cat_all">All Plants</label>
                            </div>
                            @foreach($categories as $cat)
                            <div class="form-check mb-1">
                                <input class="form-check-input" type="radio" name="category" id="cat_{{ $cat->slug }}" value="{{ $cat->slug }}" @checked(request('category') === $cat->slug)>
                                <label class="form-check-label d-flex justify-content-between w-100" for="cat_{{ $cat->slug }}">{{ $cat->name }} <span class="text-muted small">{{ $cat->products_count }}</span></label>
                            </div>
                            @endforeach
                        </fieldset>

                        <fieldset class="mb-3">
                            <legend class="fw-semibold small text-uppercase text-muted mb-2" style="font-size:.75rem">Care Level</legend>
                            <select name="difficulty" class="form-select form-select-sm" aria-label="Care level">
                                <option value="">Any</option>
                                @foreach(['Very Easy', 'Easy', 'Medium'] as $d)
                                <option value="{{ $d }}" @selected(request('difficulty') === $d)>{{ $d }}</option>
                                @endforeach
                            </select>
                        </fieldset>

                        <fieldset class="mb-3">
                            <legend class="fw-semibold small text-uppercase text-muted mb-2" style="font-size:.75rem">Light</legend>
                            <select name="light" class="form-select form-select-sm" aria-label="Light">
                                <option value="">Any</option>
                                @foreach(['Low' => 'Low light OK', 'Medium' => 'Medium', 'Indirect' => 'Bright indirect', 'Bright' => 'Bright / sunny'] as $v => $l)
                                <option value="{{ $v }}" @selected(request('light') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </fieldset>

                        <fieldset class="mb-3">
                            <legend class="fw-semibold small text-uppercase text-muted mb-2" style="font-size:.75rem">Price (Rs.)</legend>
                            <div class="row g-2">
                                <div class="col-6"><input type="number" min="0" class="form-control form-control-sm" name="min_price" placeholder="Min" aria-label="Minimum price" value="{{ request('min_price') }}"></div>
                                <div class="col-6"><input type="number" min="0" class="form-control form-control-sm" name="max_price" placeholder="Max" aria-label="Maximum price" value="{{ request('max_price') }}"></div>
                            </div>
                        </fieldset>

                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" role="switch" name="in_stock" value="1" id="inStock" @checked(request()->boolean('in_stock'))>
                            <label class="form-check-label" for="inStock">In stock only</label>
                        </div>
                        <div class="form-check form-switch mb-4">
                            <input class="form-check-input" type="checkbox" role="switch" name="on_sale" value="1" id="onSale" @checked(request()->boolean('on_sale'))>
                            <label class="form-check-label" for="onSale">On sale</label>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-green btn-sm rounded-pill">Apply Filters</button>
                            <a href="{{ route('products.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill">Clear All</a>
                        </div>
                    </form>

                    <div class="card border-0 rounded-4 p-4 mt-3 text-center d-none d-lg-block" style="background:var(--green-pale)">
                        <div style="font-size:2rem" aria-hidden="true">🧭</div>
                        <p class="fw-semibold mb-1">Not sure what to pick?</p>
                        <p class="small text-muted mb-3">Our AI matches plants to your home in 1 minute.</p>
                        <a href="{{ route('ai.finder') }}" class="btn btn-green btn-sm rounded-pill">Take the Plant Quiz</a>
                    </div>
                </div>
            </div>
        </div>

        {{-- PRODUCT GRID --}}
        <div class="col-lg-9">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h1 class="h3 section-title mb-0">{{ $currentCategory->name ?? 'All Plants' }}</h1>
                    <span class="text-muted small">{{ $products->total() }} {{ Str::plural('plant', $products->total()) }} found</span>
                </div>
                <div class="d-flex gap-2 align-items-center">
                    <button class="btn btn-outline-green btn-sm rounded-pill d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#filters" aria-controls="filters">
                        <i class="bi bi-funnel"></i> Filters @if($active->count())<span class="badge bg-success ms-1">{{ $active->count() }}</span>@endif
                    </button>
                    <label for="sortSelect" class="small text-muted d-none d-sm-inline">Sort</label>
                    <select id="sortSelect" class="form-select form-select-sm rounded-pill" style="width:auto"
                            onchange="const f=document.getElementById('filterForm'); f.sort.value=this.value; f.submit();">
                        @foreach($sorts as $key => $label)
                        <option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            @if($active->count())
            <div class="d-flex flex-wrap gap-2 mb-3">
                @foreach($active as $key => $label)
                <a href="{{ request()->fullUrlWithoutQuery([$key, 'page']) }}" class="badge rounded-pill text-bg-light border text-decoration-none py-2 px-3 fw-normal">
                    {{ $label }} <i class="bi bi-x ms-1"></i>
                </a>
                @endforeach
            </div>
            @endif

            @if($products->isEmpty())
            <div class="text-center py-5 bg-white rounded-4 shadow-sm">
                <p style="font-size:4rem" aria-hidden="true">🌱</p>
                <h2 class="h5 text-muted">No plants match these filters.</h2>
                <p class="text-muted small">Try removing a filter, or let our assistant suggest something.</p>
                <div class="d-flex gap-2 justify-content-center">
                    <a href="{{ route('products.index') }}" class="btn btn-green rounded-pill">Browse All</a>
                    <button class="btn btn-outline-green rounded-pill" data-ask="Suggest a plant for me. I couldn't find one with my filters.">Ask Leafy</button>
                </div>
            </div>
            @else
            <div class="row g-3 g-md-4">
                @foreach($products as $product)
                    @include('partials.product-card', ['product' => $product, 'cols' => 'col-xl-4'])
                @endforeach
            </div>
            <div class="mt-4 d-flex justify-content-center">
                {{ $products->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
