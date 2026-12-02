@extends('layouts.app')
@section('title', $product->name)
@section('meta_description', Str::limit($product->description ?: $product->name . ' — buy online at GreenNest, Kathmandu.', 155))
@section('og_image', $product->image_url)
@section('chat_product', $product->slug)

@push('head')
<script type="application/ld+json">
{!! json_encode(array_filter([
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => $product->name,
    'image' => $product->image_url,
    'description' => $product->description,
    'category' => $product->category->name ?? null,
    'offers' => [
        '@type' => 'Offer',
        'priceCurrency' => 'NPR',
        'price' => $product->effective_price,
        'availability' => $product->isInStock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
    ],
    'aggregateRating' => $product->rating_count ? ['@type' => 'AggregateRating', 'ratingValue' => $product->average_rating, 'reviewCount' => $product->rating_count] : null,
]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}
</script>
@endpush

@section('content')
@php($wished = in_array($product->id, $wishlistIds ?? []))
@php($petSafe = \App\Services\PlantAssistant::isPetSafe($product))
<div class="container py-5">
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('products.index') }}">Shop</a></li>
            <li class="breadcrumb-item"><a href="{{ route('products.index', ['category' => $product->category->slug]) }}">{{ $product->category->name }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $product->name }}</li>
        </ol>
    </nav>

    <div class="row g-5">
        {{-- IMAGE --}}
        <div class="col-lg-5">
            <div class="position-sticky" style="top:110px">
                <div class="rounded-4 overflow-hidden shadow-sm position-relative bg-white" style="aspect-ratio:1/1">
                    <img src="{{ $product->image_url }}" class="w-100 h-100" style="object-fit:cover" alt="{{ $product->name }}"
                         onerror="this.onerror=null;this.src='https://placehold.co/600x600/E8F5E9/2E7D32?text={{ urlencode($product->name) }}'">
                    <div class="product-card__badges">
                        @if($product->is_on_sale)<span class="badge bg-danger">-{{ $product->sale_percent }}% OFF</span>@endif
                        @if($product->is_featured)<span class="badge bg-warning text-dark">★ Bestseller</span>@endif
                    </div>
                </div>
                <div class="d-flex gap-2 mt-3 flex-wrap">
                    @if($petSafe)<span class="badge rounded-pill text-bg-light border py-2 px-3">🐾 Pet-safe</span>@endif
                    @if(\App\Services\PlantAssistant::isAirPurifier($product))<span class="badge rounded-pill text-bg-light border py-2 px-3">🌬️ Air-purifying</span>@endif
                    <span class="badge rounded-pill text-bg-light border py-2 px-3">🚚 Free valley delivery</span>
                </div>
            </div>
        </div>

        {{-- DETAILS --}}
        <div class="col-lg-7">
            <p class="text-muted mb-1">{{ $product->category->name }}</p>
            <div class="d-flex justify-content-between align-items-start gap-3">
                <h1 class="section-title mb-2" style="font-size:2.1rem">{{ $product->name }}</h1>
                <button type="button" class="btn btn-outline-danger rounded-circle js-wishlist flex-shrink-0" style="width:46px;height:46px"
                        data-url="{{ route('wishlist.toggle', $product) }}" aria-pressed="{{ $wished ? 'true' : 'false' }}"
                        aria-label="{{ $wished ? 'Remove from wishlist' : 'Add to wishlist' }}">
                    <i class="bi {{ $wished ? 'bi-heart-fill' : 'bi-heart' }}"></i>
                </button>
            </div>

            @if($product->rating_count)
            <a href="#reviews" class="d-inline-flex align-items-center gap-2 mb-3 text-decoration-none">
                <span class="stars fs-6">@for($i = 1; $i <= 5; $i++){{ $i <= round($product->average_rating) ? '★' : '☆' }}@endfor</span>
                <span class="small text-muted">{{ $product->average_rating }} · {{ $product->rating_count }} {{ Str::plural('review', $product->rating_count) }}</span>
            </a>
            @endif

            {{-- PRICE --}}
            <div class="mb-3 d-flex align-items-baseline gap-2 flex-wrap">
                <span class="display-6 fw-bold text-success">Rs. {{ number_format($product->effective_price) }}</span>
                @if($product->is_on_sale)
                    <span class="h5 text-decoration-line-through text-muted mb-0">Rs. {{ number_format($product->price) }}</span>
                    <span class="badge bg-danger">Save Rs. {{ number_format($product->price - $product->effective_price) }}</span>
                @endif
            </div>
            @if($storeDiscount > 0)
                <p class="small text-danger fw-semibold mb-3"><i class="bi bi-tag"></i> Extra {{ $storeDiscount }}% off applied at checkout</p>
            @endif

            {{-- STOCK --}}
            @if(!$product->isInStock())
                <div class="alert alert-danger py-2 small"><i class="bi bi-x-circle me-1"></i>Out of stock. <a href="#" class="alert-link js-wishlist" data-url="{{ route('wishlist.toggle', $product) }}">Save to wishlist</a> and check back soon.</div>
            @elseif($product->stock_quantity < 5)
                <div class="alert alert-warning py-2 small"><i class="bi bi-exclamation-triangle me-1"></i>Hurry, only {{ $product->stock_quantity }} left in stock!</div>
            @else
                <div class="text-success small fw-semibold mb-3"><i class="bi bi-check-circle me-1"></i>In stock, ships in 1–3 days</div>
            @endif

            @if($product->description)
            <p class="text-muted lh-lg mb-4">{{ $product->description }}</p>
            @endif

            {{-- ADD TO CART --}}
            @if($product->isInStock())
                @auth
                <form method="POST" action="{{ route('cart.add') }}" class="mb-4 js-add-to-cart">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <label class="fw-semibold" for="qty">Quantity</label>
                        <div class="input-group" style="width:140px">
                            <button type="button" class="btn btn-outline-secondary" onclick="changeQty(-1)" aria-label="Decrease quantity">−</button>
                            <input type="number" name="quantity" id="qty" class="form-control text-center" value="1" min="1" max="{{ min(99, $product->stock_quantity) }}">
                            <button type="button" class="btn btn-outline-secondary" onclick="changeQty(1)" aria-label="Increase quantity">+</button>
                        </div>
                    </div>
                    <div class="d-flex gap-3 flex-wrap">
                        <button type="submit" class="btn btn-green btn-lg px-5 rounded-pill"><i class="bi bi-bag-plus me-2"></i>Add to Cart</button>
                        <button type="submit" name="buy_now" value="1" class="btn btn-outline-green btn-lg rounded-pill px-4">Buy Now</button>
                    </div>
                </form>
                @else
                <div class="mb-4 d-flex gap-2 flex-wrap">
                    <a href="{{ route('login') }}" class="btn btn-green btn-lg px-5 rounded-pill">Log in to Buy</a>
                    <a href="{{ route('register') }}" class="btn btn-outline-green btn-lg px-4 rounded-pill">Create Account</a>
                </div>
                @endauth
            @endif

            {{-- CARE GUIDE --}}
            @if($product->light || $product->water || $product->difficulty)
            <div class="card border-0 rounded-4 p-4 mb-3" style="background:var(--green-pale)">
                <h2 class="h6 fw-bold mb-3">🌿 Care Guide</h2>
                <div class="row text-center g-3">
                    @foreach([['☀️', 'Light', $product->light], ['💧', 'Water', $product->water], ['🌱', 'Care level', $product->difficulty], ['🐾', 'Pets', $petSafe ? 'Pet-safe' : 'Keep away']] as [$icon, $label, $val])
                    @if($val)
                    <div class="col-6 col-md-3">
                        <div class="rounded-3 bg-white p-3 h-100 shadow-sm">
                            <div style="font-size:1.4rem" aria-hidden="true">{{ $icon }}</div>
                            <div class="fw-semibold small">{{ $label }}</div>
                            <div class="text-muted" style="font-size:.82rem">{{ $val }}</div>
                        </div>
                    </div>
                    @endif
                    @endforeach
                </div>
            </div>
            @endif

            {{-- ASK AI --}}
            <div class="card border rounded-4 p-3">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="ai-chip"><i class="bi bi-stars"></i> ASK LEAFY</span>
                    <span class="small text-muted">Questions about this plant? Get instant AI answers.</span>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button class="chat-chip" data-ask="How do I care for the {{ $product->name }}?">How do I care for it?</button>
                    <button class="chat-chip" data-ask="Is the {{ $product->name }} safe for cats and dogs?">Is it pet-safe?</button>
                    <button class="chat-chip" data-ask="Will the {{ $product->name }} survive in a low-light room?">Low light OK?</button>
                    <button class="chat-chip" data-ask="What plants pair well with the {{ $product->name }}?">What pairs well with it?</button>
                </div>
            </div>
        </div>
    </div>

    {{-- REVIEWS --}}
    <section id="reviews" class="mt-5 pt-4 border-top" aria-labelledby="reviewsHeading">
        <div class="row g-5">
            <div class="col-lg-4">
                <h2 id="reviewsHeading" class="h4 section-title mb-3">Customer Reviews</h2>
                @if($product->rating_count)
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="display-5 fw-bold">{{ $product->average_rating }}</span>
                    <div>
                        <div class="stars fs-5">@for($i = 1; $i <= 5; $i++){{ $i <= round($product->average_rating) ? '★' : '☆' }}@endfor</div>
                        <div class="small text-muted">{{ $product->rating_count }} {{ Str::plural('review', $product->rating_count) }}</div>
                    </div>
                </div>
                @foreach($ratingBreakdown as $stars => $count)
                <div class="d-flex align-items-center gap-2 small mb-1">
                    <span style="width:28px">{{ $stars }}★</span>
                    <div class="progress flex-grow-1" style="height:8px" role="progressbar" aria-label="{{ $stars }} star reviews" aria-valuenow="{{ $count }}" aria-valuemin="0" aria-valuemax="{{ $product->rating_count }}">
                        <div class="progress-bar bg-warning" style="width:{{ $product->rating_count ? $count / $product->rating_count * 100 : 0 }}%"></div>
                    </div>
                    <span class="text-muted" style="width:24px">{{ $count }}</span>
                </div>
                @endforeach
                @else
                <p class="text-muted">No reviews yet.</p>
                @endif

                {{-- REVIEW FORM --}}
                <div class="mt-4">
                @auth
                    @if($canReview)
                    <form method="POST" action="{{ route('reviews.store', $product) }}" class="card border-0 shadow-sm rounded-4 p-3">
                        @csrf
                        <p class="fw-semibold mb-2">{{ $userReview ? 'Update your review' : 'Write a review' }}</p>
                        <div class="rating-input mb-2" role="radiogroup" aria-label="Rating">
                            @for($i = 5; $i >= 1; $i--)
                            <input type="radio" name="rating" id="star{{ $i }}" value="{{ $i }}" @checked(old('rating', $userReview->rating ?? null) == $i) required>
                            <label for="star{{ $i }}" title="{{ $i }} {{ Str::plural('star', $i) }}">★</label>
                            @endfor
                        </div>
                        @error('rating')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                        <textarea name="comment" rows="3" class="form-control mb-2" maxlength="1000" placeholder="How is your plant doing?" aria-label="Review comment">{{ old('comment', $userReview->comment ?? '') }}</textarea>
                        <button class="btn btn-green btn-sm rounded-pill">{{ $userReview ? 'Update Review' : 'Submit Review' }}</button>
                    </form>
                    @else
                    <p class="small text-muted"><i class="bi bi-patch-check me-1"></i>Only verified buyers can review this plant.</p>
                    @endif
                @else
                    <p class="small text-muted"><a href="{{ route('login') }}">Log in</a> to review plants you've bought.</p>
                @endauth
                </div>
            </div>
            <div class="col-lg-8">
                @forelse($product->reviews as $review)
                <article class="bg-white rounded-4 p-4 shadow-sm mb-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold" style="width:38px;height:38px" aria-hidden="true">{{ strtoupper(substr($review->user->name ?? '?', 0, 1)) }}</div>
                            <div>
                                <div class="fw-semibold small">{{ $review->user->name ?? 'Customer' }} <span class="badge text-bg-light border fw-normal"><i class="bi bi-patch-check-fill text-success"></i> Verified buyer</span></div>
                                <div class="text-muted" style="font-size:.78rem">{{ $review->created_at->diffForHumans() }}</div>
                            </div>
                        </div>
                        <div class="stars" aria-label="{{ $review->rating }} out of 5">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</div>
                    </div>
                    @if($review->comment)<p class="mb-0 text-muted">{{ $review->comment }}</p>@endif
                    @auth
                    @if($review->user_id === auth()->id() || auth()->user()->isAdmin())
                    <form method="POST" action="{{ route('reviews.destroy', $review) }}" class="mt-2" onsubmit="return confirm('Delete this review?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-link btn-sm text-danger p-0">Delete</button>
                    </form>
                    @endif
                    @endauth
                </article>
                @empty
                <div class="text-center py-5 bg-white rounded-4 shadow-sm">
                    <div style="font-size:3rem" aria-hidden="true">💬</div>
                    <p class="text-muted mb-0">Be the first to share how this plant is doing!</p>
                </div>
                @endforelse
            </div>
        </div>
    </section>

    {{-- RELATED --}}
    @if($related->count())
    <section class="mt-5 pt-4 border-top" aria-labelledby="relatedHeading">
        <h2 id="relatedHeading" class="h4 section-title mb-4">You May Also Like</h2>
        <div class="row g-3 g-md-4">
            @foreach($related as $p)
                @include('partials.product-card', ['product' => $p])
            @endforeach
        </div>
    </section>
    @endif
</div>
@endsection

@section('scripts')
<script>
function changeQty(delta) {
    const el = document.getElementById('qty');
    el.value = Math.min(Math.max((parseInt(el.value) || 1) + delta, 1), parseInt(el.max));
}
</script>
@endsection
