@php($wished = in_array($product->id, $wishlistIds ?? []))
<div class="col-6 col-md-4 {{ $cols ?? 'col-lg-3' }} product-col">
    <article class="card product-card h-100">
        <div class="product-card__media">
            <a href="{{ route('products.show', $product->slug) }}" tabindex="-1" aria-hidden="true">
                <img src="{{ $product->image_url }}" class="product-card__img" alt="{{ $product->name }}" loading="lazy"
                     onerror="this.onerror=null;this.src='https://placehold.co/600x600/E8F5E9/2E7D32?text={{ urlencode($product->name) }}'">
            </a>
            <div class="product-card__badges">
                @if($product->is_on_sale)
                    <span class="badge bg-danger">-{{ $product->sale_percent }}%</span>
                @endif
                @if($product->is_featured)
                    <span class="badge bg-warning text-dark">★ Bestseller</span>
                @endif
                @if($product->stock_quantity > 0 && $product->stock_quantity < 5)
                    <span class="badge badge-stock-low">Only {{ $product->stock_quantity }} left</span>
                @endif
            </div>
            <button type="button" class="wish-btn js-wishlist" data-url="{{ route('wishlist.toggle', $product) }}"
                    @isset($removeOnUnwish) data-remove-card @endisset
                    aria-pressed="{{ $wished ? 'true' : 'false' }}" aria-label="{{ $wished ? 'Remove from wishlist' : 'Add to wishlist' }}">
                <i class="bi {{ $wished ? 'bi-heart-fill' : 'bi-heart' }}"></i>
            </button>
            @unless($product->isInStock())
                <div class="out-overlay">Sold out</div>
            @endunless
        </div>
        <div class="card-body d-flex flex-column p-3">
            <p class="product-card__meta mb-1">{{ $product->category->name ?? '' }}@if($product->difficulty) · {{ $product->difficulty }}@endif</p>
            <h3 class="h6 mb-1"><a href="{{ route('products.show', $product->slug) }}" class="product-card__title">{{ $product->name }}</a></h3>
            @if($product->rating_count)
            <div class="d-flex align-items-center gap-1 mb-1" aria-label="Rated {{ $product->average_rating }} out of 5">
                <span class="stars">@for($i = 1; $i <= 5; $i++){{ $i <= round($product->average_rating) ? '★' : '☆' }}@endfor</span>
                <span class="product-card__meta">({{ $product->rating_count }})</span>
            </div>
            @endif
            <div class="mt-auto pt-2">
                <div class="d-flex align-items-baseline gap-2 mb-2 flex-wrap">
                    <span class="fw-bold text-success" style="font-size:1.08rem">Rs. {{ number_format($product->effective_price) }}</span>
                    @if($product->is_on_sale)
                        <span class="text-decoration-line-through text-muted small">Rs. {{ number_format($product->price) }}</span>
                    @endif
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('products.show', $product->slug) }}" class="btn btn-outline-green btn-sm flex-grow-1 rounded-pill">View</a>
                    @if($product->isInStock())
                        @auth
                        <form method="POST" action="{{ route('cart.add') }}" class="js-add-to-cart">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit" class="btn btn-green btn-sm rounded-pill px-3" aria-label="Add {{ $product->name }} to cart"><i class="bi bi-bag-plus"></i></button>
                        </form>
                        @else
                        <a href="{{ route('login') }}" class="btn btn-green btn-sm rounded-pill px-3" aria-label="Log in to buy {{ $product->name }}"><i class="bi bi-bag-plus"></i></a>
                        @endauth
                    @else
                        <button class="btn btn-secondary btn-sm rounded-pill px-3" disabled aria-label="Out of stock"><i class="bi bi-bag-x"></i></button>
                    @endif
                </div>
            </div>
        </div>
    </article>
</div>
