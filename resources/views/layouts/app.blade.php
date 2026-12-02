<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'GreenNest') — Bring Nature Home</title>
    <meta name="description" content="@yield('meta_description', 'GreenNest — Premium indoor plants delivered in Kathmandu Valley. Shop air-purifying plants, succulents, flowering plants and more, with a free AI plant-care assistant.')">
    <meta name="theme-color" content="#2E7D32">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta property="og:site_name" content="GreenNest">
    <meta property="og:title" content="@yield('title', 'GreenNest') — Bring Nature Home">
    <meta property="og:description" content="@yield('meta_description', 'Premium indoor plants delivered in Kathmandu Valley.')">
    <meta property="og:image" content="@yield('og_image', asset('images/products/monstera-deliciosa.jpg'))">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🌿</text></svg>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="{{ asset('css/store.css') }}?v={{ filemtime(public_path('css/store.css')) }}" rel="stylesheet">
    <style>@yield('styles')</style>
    @stack('head')
</head>
<body>
<a href="#main" class="skip-link">Skip to content</a>

@php $announcement = \App\Models\Setting::get('announcement'); @endphp
@if($announcement || $storeDiscount > 0)
<div class="announce">
    @if($storeDiscount > 0)<strong>🎉 {{ $storeDiscount }}% off everything</strong>, applied at checkout. @endif
    {{ $announcement }}
</div>
@endif

{{-- NAVBAR --}}
<div class="container">
    <nav class="navbar navbar-expand-lg navbar-floating" aria-label="Main navigation">
        <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('home') }}">
            <span style="font-size:1.7rem;line-height:1" aria-hidden="true">🌿</span> GreenNest
        </a>
        <div class="d-flex align-items-center gap-1 d-lg-none ms-auto me-1">
            @auth
            <a class="nav-link px-2" href="{{ route('cart.index') }}" aria-label="Cart">
                <span class="icon-wrap"><i class="bi bi-cart3 fs-5"></i></span>
            </a>
            @endauth
        </div>
        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navMain" aria-controls="navMain" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMain">
            {{-- LIVE SEARCH --}}
            <form class="search-wrap mx-auto my-3 my-lg-0" style="max-width:360px;width:100%" action="{{ route('products.search') }}" method="GET" role="search">
                <div class="input-group">
                    <input id="navSearch" class="form-control border-success border-end-0 bg-light rounded-start-pill ps-4" type="search" name="q"
                           placeholder="Search plants…" aria-label="Search plants" value="{{ request('q') }}" autocomplete="off"
                           role="combobox" aria-expanded="false" aria-controls="searchSuggest">
                    <button class="btn btn-green rounded-end-pill px-3" type="submit" aria-label="Search"><i class="bi bi-search"></i></button>
                </div>
                <div class="search-suggest" id="searchSuggest" role="listbox"></div>
            </form>

            <ul class="navbar-nav ms-auto align-items-lg-center gap-1">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}" href="{{ route('products.index') }}"><i class="bi bi-shop"></i> Shop</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle {{ request()->routeIs('ai.*') ? 'active' : '' }}" href="#" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-stars"></i> AI Tools
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('ai.finder') }}"><i class="bi bi-compass me-2 text-success"></i>Plant Finder <small class="text-muted d-block ms-4">Find your perfect plant</small></a></li>
                        <li><a class="dropdown-item" href="{{ route('ai.doctor') }}"><i class="bi bi-heart-pulse me-2 text-danger"></i>Plant Doctor <small class="text-muted d-block ms-4">Diagnose a sick plant</small></a></li>
                        <li><a class="dropdown-item" href="#" data-ask="Hi Leafy! What can you help me with?"><i class="bi bi-chat-dots me-2 text-primary"></i>Ask Leafy <small class="text-muted d-block ms-4">Chat with our plant expert</small></a></li>
                    </ul>
                </li>
                @auth
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('wishlist.index') }}" aria-label="Wishlist">
                            <span class="icon-wrap"><i class="bi bi-heart fs-5"></i>
                                <span id="wishCount" class="icon-badge badge rounded-pill bg-danger {{ count($wishlistIds) ? '' : 'd-none' }}">{{ count($wishlistIds) }}</span>
                            </span>
                            <span class="d-lg-none ms-2">Wishlist</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('cart.index') }}" aria-label="Cart">
                            <span class="icon-wrap"><i class="bi bi-cart3 fs-5"></i>
                                <span id="cartCount" class="icon-badge badge rounded-pill bg-danger {{ $cartCount ? '' : 'd-none' }}">{{ $cartCount }}</span>
                            </span>
                            <span class="d-lg-none ms-2">Cart</span>
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle fs-5 text-success"></i>
                            <span class="fw-semibold">{{ Str::limit(auth()->user()->name, 12) }}</span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="{{ route('profile.index') }}"><i class="bi bi-person me-2 text-muted"></i>My Profile</a></li>
                            <li><a class="dropdown-item" href="{{ route('profile.orders') }}"><i class="bi bi-bag-check me-2 text-muted"></i>My Orders</a></li>
                            <li><a class="dropdown-item" href="{{ route('wishlist.index') }}"><i class="bi bi-heart me-2 text-muted"></i>Wishlist</a></li>
                            @if(auth()->user()->isAdmin())
                            <li><hr class="dropdown-divider opacity-25"></li>
                            <li><a class="dropdown-item text-success fw-bold" href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2 me-2"></i>Admin Panel</a></li>
                            @endif
                            <li><hr class="dropdown-divider opacity-25"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                                </form>
                            </li>
                        </ul>
                    </li>
                @else
                    <li class="nav-item"><a class="nav-link" href="{{ route('login') }}"><i class="bi bi-box-arrow-in-right"></i> Login</a></li>
                    <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
                        <a class="btn btn-green rounded-pill px-4 fw-semibold shadow-sm" href="{{ route('register') }}">Sign Up</a>
                    </li>
                @endauth
            </ul>
        </div>
    </nav>
</div>

{{-- TOASTS --}}
<div class="toast-container" id="toastWrap" aria-live="polite">
    @foreach(['success' => 'success', 'error' => 'danger', 'status' => 'success'] as $key => $variant)
        @if(session($key) && !($key === 'status' && (request()->routeIs('login', 'password.*', 'verification.*') || !str_contains(session($key), ' '))))
        <div class="toast show align-items-center border-0 text-bg-{{ $variant }} mb-2 js-flash" role="{{ $variant === 'danger' ? 'alert' : 'status' }}">
            <div class="d-flex">
                <div class="toast-body fw-semibold">
                    <i class="bi {{ $variant === 'success' ? 'bi-check-circle' : 'bi-exclamation-triangle' }} me-2"></i>{{ session($key) }}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
        @endif
    @endforeach
    @if($errors->newsletter->any())
        <div class="toast show align-items-center border-0 text-bg-danger mb-2 js-flash" role="alert">
            <div class="d-flex"><div class="toast-body fw-semibold">{{ $errors->newsletter->first() }}</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button></div>
        </div>
    @endif
</div>

{{-- PAGE CONTENT --}}
<main id="main">
    @yield('content')
</main>

{{-- FOOTER --}}
<footer class="site-footer mt-5 py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <h5 class="fw-bold text-white mb-3">🌿 GreenNest</h5>
                <p class="small opacity-75">Healthy, hand-picked indoor plants delivered free across Kathmandu Valley, plus free AI help to keep them thriving.</p>
                <p class="small mb-1"><i class="bi bi-geo-alt me-2"></i>Kathmandu, Nepal</p>
                <p class="small mb-0"><i class="bi bi-chat-dots me-2"></i><a href="#" data-ask="How can I contact GreenNest?">Ask Leafy, our AI assistant</a></p>
            </div>
            <div class="col-6 col-lg-2">
                <h6 class="text-white fw-semibold mb-3">Shop</h6>
                <ul class="list-unstyled small d-grid gap-1">
                    <li><a href="{{ route('products.index') }}">All Plants</a></li>
                    <li><a href="{{ route('products.index', ['category' => 'air-purifying']) }}">Air-Purifying</a></li>
                    <li><a href="{{ route('products.index', ['category' => 'succulent']) }}">Succulents</a></li>
                    <li><a href="{{ route('products.index', ['category' => 'low-maintenance']) }}">Low Maintenance</a></li>
                    <li><a href="{{ route('products.index', ['on_sale' => 1]) }}">On Sale</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-2">
                <h6 class="text-white fw-semibold mb-3">AI Tools</h6>
                <ul class="list-unstyled small d-grid gap-1">
                    <li><a href="{{ route('ai.finder') }}">Plant Finder</a></li>
                    <li><a href="{{ route('ai.doctor') }}">Plant Doctor</a></li>
                    <li><a href="#" data-ask="Give me a basic plant care checklist">Care Assistant</a></li>
                </ul>
                <h6 class="text-white fw-semibold mb-2 mt-3">Account</h6>
                <ul class="list-unstyled small d-grid gap-1">
                    @auth
                    <li><a href="{{ route('profile.orders') }}">My Orders</a></li>
                    <li><a href="{{ route('wishlist.index') }}">Wishlist</a></li>
                    @else
                    <li><a href="{{ route('login') }}">Login</a></li>
                    <li><a href="{{ route('register') }}">Register</a></li>
                    @endauth
                </ul>
            </div>
            <div class="col-lg-4">
                <h6 class="text-white fw-semibold mb-3">Get plant care tips</h6>
                <form method="POST" action="{{ route('newsletter.subscribe') }}">
                    @csrf
                    <div class="input-group mb-2">
                        <input type="email" name="email" class="form-control" placeholder="your@email.com" aria-label="Email address" required value="{{ auth()->user()->email ?? '' }}">
                        <button class="btn btn-green" type="submit">Subscribe</button>
                    </div>
                </form>
                <p class="small opacity-75 mb-2">Seasonal care guides and new arrivals. No spam.</p>
                <p class="small opacity-75 mb-0">🇳🇵 Kathmandu Valley delivery · 💚 eSewa · 💵 Cash on Delivery</p>
            </div>
        </div>
        <hr class="border-secondary my-4">
        <div class="d-flex flex-column flex-md-row justify-content-between small opacity-75 gap-2">
            <span>&copy; {{ date('Y') }} GreenNest. All rights reserved.</span>
            <span>Secure payments via <strong>eSewa</strong></span>
        </div>
    </div>
</footer>

<button id="backToTop" class="btn btn-light shadow" aria-label="Back to top"><i class="bi bi-arrow-up"></i></button>

{{-- AI CHATBOT --}}
<div id="chatTeaser" class="chat-teaser d-none" role="button" tabindex="0">👋 Need help choosing a plant? <strong>Ask Leafy!</strong></div>
<button id="chatFab" class="chat-fab" aria-label="Chat with Leafy, the AI plant assistant" aria-expanded="false" aria-controls="chatPanel">
    <span class="pulse" aria-hidden="true"></span><i class="bi bi-chat-dots-fill"></i>
</button>
<section id="chatPanel" class="chat-panel" aria-label="Leafy AI assistant" role="dialog">
    <div class="chat-head">
        <div class="chat-avatar" aria-hidden="true">🌿</div>
        <div class="flex-grow-1">
            <div class="fw-bold">Leafy</div>
            <small><span class="d-inline-block rounded-circle bg-success me-1" style="width:8px;height:8px;background:#A5D6A7!important"></span>AI plant expert · usually instant</small>
        </div>
        <button class="btn-icon" id="chatReset" title="New conversation" aria-label="Start a new conversation"><i class="bi bi-arrow-counterclockwise"></i></button>
        <button class="btn-icon" id="chatClose" title="Close" aria-label="Close chat"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="chat-body" id="chatBody" aria-live="polite"></div>
    <div class="chat-foot">
        <form id="chatForm" class="d-flex gap-2 align-items-end">
            <label for="chatInput" class="visually-hidden">Message</label>
            <textarea id="chatInput" class="form-control" rows="1" maxlength="1000" placeholder="Ask about plants, care or orders…"></textarea>
            <button class="btn btn-green send" type="submit" aria-label="Send"><i class="bi bi-send-fill"></i></button>
        </form>
        <div class="chat-note">Leafy can make mistakes. Check important info.</div>
    </div>
</section>

@php
    $gnConfig = [
        'loggedIn'     => auth()->check(),
        'loginUrl'     => route('login'),
        'chatUrl'      => route('ai.chat'),
        'suggestUrl'   => route('products.suggest'),
        'searchUrl'    => route('products.search'),
        'chatProduct'  => trim($__env->yieldContent('chat_product')) ?: null,
        'chatGreeting' => auth()->check()
            ? 'Namaste, ' . Str::before(auth()->user()->name, ' ') . "! 🌿 I'm **Leafy**, your plant assistant. Ask me about plants, care problems, or your orders."
            : null,
    ];
@endphp
<script>window.GreenNest = {!! json_encode($gnConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!};</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/store.js') }}?v={{ filemtime(public_path('js/store.js')) }}"></script>
<script>
document.querySelectorAll('.js-flash').forEach(t => setTimeout(() => bootstrap.Toast.getOrCreateInstance(t).hide(), 4500));
</script>
@yield('scripts')
@stack('scripts')
</body>
</html>
