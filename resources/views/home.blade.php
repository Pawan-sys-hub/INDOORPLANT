@extends('layouts.app')
@section('title', 'GreenNest — Premium Indoor Plants in Kathmandu')

@section('content')

{{-- HERO --}}
<section class="hero-section text-white mt-n5 pt-5 {{ $heroBanner ? 'has-image' : '' }}"
         @if($heroBanner) style="background-image:url('{{ asset('storage/' . $heroBanner) }}')" @endif>
    <div class="container position-relative py-5" style="z-index:1">
        <div class="row align-items-center g-5">
            <div class="col-lg-6 fade-up">
                <span class="ai-chip mb-3"><i class="bi bi-truck"></i> FREE DELIVERY IN KATHMANDU VALLEY</span>
                <h1 class="display-4 fw-bold mb-3" style="font-family:'Playfair Display',serif;line-height:1.12">{{ $heroHeadline }}</h1>
                <p class="lead mb-4 opacity-90" style="font-size:1.12rem">{{ $heroSubtext }}</p>
                <div class="d-flex gap-3 flex-wrap mb-4">
                    <a href="{{ route('products.index') }}" class="btn btn-light btn-lg px-4 fw-bold text-success rounded-pill">Shop Plants <i class="bi bi-arrow-right ms-1"></i></a>
                    <a href="{{ route('ai.finder') }}" class="btn btn-outline-light btn-lg px-4 rounded-pill"><i class="bi bi-stars me-1"></i>Find My Plant</a>
                </div>
                <div class="d-flex gap-4 small opacity-90 flex-wrap">
                    <span><strong class="fs-5 d-block">{{ $productCount }}+</strong>plant varieties</span>
                    <span><strong class="fs-5 d-block">1–3 days</strong>valley delivery</span>
                    <span><strong class="fs-5 d-block">24/7</strong>AI plant help</span>
                </div>
            </div>
            @if(!$heroBanner && $heroImages->count() >= 4)
            <div class="col-lg-6 d-none d-lg-block">
                <div class="hero-collage px-5">
                    @foreach($heroImages as $img)
                        <img src="{{ $img->image_url }}" alt="{{ $img->name }}">
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>
</section>

{{-- TRUST STRIP --}}
<div class="trust-strip py-3">
    <div class="container">
        <div class="row text-center g-2 small">
            <div class="col-6 col-md-3"><i class="bi bi-truck me-2"></i>Free valley delivery</div>
            <div class="col-6 col-md-3"><i class="bi bi-shield-check me-2"></i>Secure eSewa / COD</div>
            <div class="col-6 col-md-3"><i class="bi bi-flower1 me-2"></i>Healthy plant promise</div>
            <div class="col-6 col-md-3"><i class="bi bi-robot me-2"></i>Free AI care assistant</div>
        </div>
    </div>
</div>

{{-- CATEGORIES --}}
<section class="container my-5" aria-labelledby="catHeading">
    <h2 id="catHeading" class="section-title text-center mb-4">Shop by Category</h2>
    <div class="row g-3 justify-content-center">
        @foreach($categories as $cat)
        <div class="col-6 col-sm-4 col-md-2">
            <a href="{{ route('products.index', ['category' => $cat->slug]) }}" class="category-card d-block text-center p-3 h-100">
                <p class="icon mb-1" aria-hidden="true">{{ $cat->icon }}</p>
                <p class="mb-0 small fw-semibold text-dark">{{ $cat->name }}</p>
                <p class="mb-0" style="font-size:.75rem;color:#6b6b6b">{{ $cat->products_count }} plants</p>
            </a>
        </div>
        @endforeach
    </div>
</section>

{{-- AI FEATURES --}}
<section class="py-5" style="background:linear-gradient(180deg,#F1F8E9 0%,#FAFAF7 100%)" aria-labelledby="aiHeading">
    <div class="container">
        <div class="text-center mb-4">
            <span class="ai-chip mb-2"><i class="bi bi-stars"></i> FREE AI TOOLS</span>
            <h2 id="aiHeading" class="section-title mb-2">Your Personal Plant Expert</h2>
            <p class="text-muted mx-auto" style="max-width:560px">Not sure what to buy or why your plant looks sad? Our AI helps you choose, care for and save your plants, at no cost.</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <a href="{{ route('ai.finder') }}" class="ai-card">
                    <div class="ai-icon" style="background:#E8F5E9">🧭</div>
                    <h3 class="h5 fw-bold">Plant Finder</h3>
                    <p class="text-muted small mb-3">Answer 5 quick questions about your light, space, pets and routine. Get plants ranked by how well they'll thrive with you.</p>
                    <span class="text-success fw-semibold small">Take the quiz <i class="bi bi-arrow-right"></i></span>
                </a>
            </div>
            <div class="col-md-4">
                <a href="{{ route('ai.doctor') }}" class="ai-card">
                    <div class="ai-icon" style="background:#FFEBEE">🩺</div>
                    <h3 class="h5 fw-bold">Plant Doctor</h3>
                    <p class="text-muted small mb-3">Yellow leaves? Brown tips? Bugs? Describe the symptoms or upload a photo and get a diagnosis with a step-by-step treatment plan.</p>
                    <span class="text-success fw-semibold small">Diagnose my plant <i class="bi bi-arrow-right"></i></span>
                </a>
            </div>
            <div class="col-md-4">
                <a href="#" class="ai-card" data-ask="Hi Leafy! Can you recommend an easy plant for my bedroom?">
                    <div class="ai-icon" style="background:#E3F2FD">💬</div>
                    <h3 class="h5 fw-bold">Ask Leafy</h3>
                    <p class="text-muted small mb-3">Chat with our AI assistant any time for plant recommendations, care tips, order tracking and delivery questions.</p>
                    <span class="text-success fw-semibold small">Start chatting <i class="bi bi-arrow-right"></i></span>
                </a>
            </div>
        </div>
    </div>
</section>

{{-- BEST SELLERS --}}
@if($bestSellers->count())
<section class="container my-5" aria-labelledby="bestHeading">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 id="bestHeading" class="section-title mb-0">🏆 Best Sellers</h2>
        <a href="{{ route('products.index', ['sort' => 'popular']) }}" class="btn btn-outline-green rounded-pill px-3 btn-sm">View All</a>
    </div>
    <div class="row g-3 g-md-4">
        @foreach($bestSellers as $product)
            @include('partials.product-card', ['product' => $product])
        @endforeach
    </div>
</section>
@endif

{{-- ON SALE --}}
@if($onSale->count())
<section class="py-5" style="background:#FFF8E1" aria-labelledby="saleHeading">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 id="saleHeading" class="section-title mb-0">🔥 On Sale</h2>
            <a href="{{ route('products.index', ['on_sale' => 1]) }}" class="btn btn-outline-green rounded-pill px-3 btn-sm">All Deals</a>
        </div>
        <div class="row g-3 g-md-4">
            @foreach($onSale as $product)
                @include('partials.product-card', ['product' => $product])
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- NEW ARRIVALS --}}
<section class="container my-5" aria-labelledby="newHeading">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 id="newHeading" class="section-title mb-0">New Arrivals</h2>
        <a href="{{ route('products.index') }}" class="btn btn-outline-green rounded-pill px-3 btn-sm">View All <i class="bi bi-arrow-right ms-1"></i></a>
    </div>
    <div class="row g-3 g-md-4">
        @foreach($newArrivals as $product)
            @include('partials.product-card', ['product' => $product])
        @endforeach
    </div>
</section>

{{-- TESTIMONIALS --}}
@if($testimonials->count())
<section class="py-5" style="background:var(--green-pale)" aria-labelledby="loveHeading">
    <div class="container">
        <h2 id="loveHeading" class="section-title text-center mb-4">Loved by Plant Parents</h2>
        <div class="row g-4 justify-content-center">
            @foreach($testimonials as $t)
            <div class="col-md-4">
                <figure class="bg-white rounded-4 p-4 h-100 shadow-sm mb-0">
                    <div class="stars mb-2" aria-label="{{ $t->rating }} stars">{{ str_repeat('★', $t->rating) }}{{ str_repeat('☆', 5 - $t->rating) }}</div>
                    <blockquote class="mb-3 small">“{{ Str::limit($t->comment, 180) }}”</blockquote>
                    <figcaption class="small text-muted">— {{ $t->user->name ?? 'Customer' }} on <a href="{{ route('products.show', $t->product->slug) }}">{{ $t->product->name }}</a></figcaption>
                </figure>
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- FAQ --}}
<section class="container my-5" aria-labelledby="faqHeading">
    <div class="row g-5">
        <div class="col-lg-4">
            <h2 id="faqHeading" class="section-title">Frequently Asked Questions</h2>
            <p class="text-muted">Can't find your answer? Leafy, our AI assistant, can help any time.</p>
            <button class="btn btn-green rounded-pill px-4" data-ask="I have a question about ordering from GreenNest"><i class="bi bi-chat-dots me-2"></i>Ask Leafy</button>
        </div>
        <div class="col-lg-8">
            <div class="accordion accordion-flush" id="faq">
                @foreach([
                    ['Where do you deliver?', 'We deliver free across Kathmandu Valley (Kathmandu, Lalitpur and Bhaktapur), usually within 1–3 days.'],
                    ['How can I pay?', 'Pay securely online with eSewa, or choose Cash on Delivery. If an eSewa payment fails, you can retry or switch to Cash on Delivery from My Orders.'],
                    ['Can I cancel my order?', 'Yes. Unpaid orders that have not shipped yet can be cancelled from My Orders with one click.'],
                    ['What if my plant arrives damaged?', 'Contact us within 3 days of delivery with a photo and we will help with a replacement.'],
                    ['I\'m a beginner. Which plant should I start with?', 'Snake plant, ZZ plant and money plant (pothos) are almost impossible to kill. Or take our 1-minute Plant Finder quiz for a personalised pick.'],
                ] as $i => [$q, $a])
                <div class="accordion-item bg-transparent">
                    <h3 class="accordion-header">
                        <button class="accordion-button collapsed bg-transparent fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#faq{{ $i }}" aria-expanded="false">{{ $q }}</button>
                    </h3>
                    <div id="faq{{ $i }}" class="accordion-collapse collapse" data-bs-parent="#faq">
                        <div class="accordion-body text-muted">{{ $a }}</div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- CTA BANNER --}}
<section class="container my-5">
    <div class="rounded-4 p-5 text-center" style="background:linear-gradient(135deg,#1B5E20,#2E7D32);color:#fff">
        <h2 class="fw-bold mb-2" style="font-family:'Playfair Display',serif">Ready to Go Green? 🌱</h2>
        <p class="mb-4 opacity-90">Browse our catalog of {{ $productCount }} handpicked indoor plants.</p>
        <div class="d-flex gap-3 justify-content-center flex-wrap">
            <a href="{{ route('products.index') }}" class="btn btn-light btn-lg px-5 fw-bold text-success rounded-pill">Shop Now</a>
            <a href="{{ route('ai.finder') }}" class="btn btn-outline-light btn-lg px-4 rounded-pill"><i class="bi bi-stars me-1"></i>Help Me Choose</a>
        </div>
    </div>
</section>

@endsection
