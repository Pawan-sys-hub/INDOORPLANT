@extends('layouts.app')
@section('title', 'My Profile')

@section('content')
<div class="container py-5">
    <div class="row g-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-4 text-center">
                <div class="rounded-circle bg-success d-flex align-items-center justify-content-center mx-auto mb-3" style="width:80px;height:80px;font-size:2rem;color:#fff">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <h6 class="fw-bold">{{ $user->name }}</h6>
                <p class="text-muted small">{{ $user->email }}</p>
                <p class="text-muted small mb-0">Member since {{ $user->created_at?->format('M Y') }}</p>
                <hr>
                <div class="d-grid gap-2">
                    <a href="{{ route('profile.orders') }}" class="btn btn-outline-green btn-sm rounded-pill"><i class="bi bi-bag-check me-1"></i>My Orders</a>
                    <a href="{{ route('wishlist.index') }}" class="btn btn-outline-green btn-sm rounded-pill"><i class="bi bi-heart me-1"></i>Wishlist</a>
                </div>
            </div>
        </div>
        <div class="col-md-9">
            <div class="row g-3 mb-4">
                @foreach([['Orders', $stats['orders'], 'bi-bag-check', route('profile.orders')], ['Total spent', 'Rs. ' . number_format($stats['spent']), 'bi-wallet2', null], ['Wishlist', $stats['wishlist'], 'bi-heart', route('wishlist.index')], ['Reviews', $stats['reviews'], 'bi-star', null]] as [$label, $val, $icon, $link])
                <div class="col-6 col-lg-3">
                    <{{ $link ? 'a href=' . $link : 'div' }} class="card border-0 shadow-sm rounded-4 p-3 h-100 text-decoration-none text-dark">
                        <i class="bi {{ $icon }} text-success fs-4"></i>
                        <div class="fw-bold fs-5">{{ $val }}</div>
                        <div class="small text-muted">{{ $label }}</div>
                    </{{ $link ? 'a' : 'div' }}>
                </div>
                @endforeach
            </div>
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h5 class="fw-bold mb-4">Edit Profile</h5>
                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf @method('PUT')
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Full Name</label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Phone</label>
                            <input type="tel" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $user->phone) }}">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Delivery Address</label>
                            <textarea name="address" class="form-control" rows="3">{{ old('address', $user->address) }}</textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold text-muted">Email (cannot change)</label>
                            <input type="email" class="form-control bg-light" value="{{ $user->email }}" disabled>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-green mt-4 rounded-pill px-4">Save Changes</button>
                </form>
            </div>

            <div class="card border-0 shadow-sm rounded-4 p-4 mt-4">
                <h5 class="fw-bold mb-1">Change Password</h5>
                <p class="text-muted small mb-4">Use a long password you don't use anywhere else.</p>
                @if(session('status') === 'password-updated')
                    <div class="alert alert-success py-2 small"><i class="bi bi-check-circle me-1"></i>Password updated.</div>
                @endif
                <form method="POST" action="{{ route('password.update') }}">
                    @csrf @method('PUT')
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold" for="current_password">Current password</label>
                            <input id="current_password" type="password" name="current_password" class="form-control @error('current_password', 'updatePassword') is-invalid @enderror" autocomplete="current-password" required>
                            @error('current_password', 'updatePassword')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold" for="new_password">New password</label>
                            <input id="new_password" type="password" name="password" class="form-control @error('password', 'updatePassword') is-invalid @enderror" autocomplete="new-password" required>
                            @error('password', 'updatePassword')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold" for="password_confirmation">Confirm new password</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" autocomplete="new-password" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-outline-green mt-4 rounded-pill px-4">Update Password</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
