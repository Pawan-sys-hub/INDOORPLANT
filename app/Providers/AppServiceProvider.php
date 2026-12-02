<?php

namespace App\Providers;

use App\Models\CartItem;
use App\Models\Setting;
use App\Models\Wishlist;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Protect the (free-tier) LLM quota: 20 AI requests / minute per user or IP
        RateLimiter::for('ai', fn (Request $request) => Limit::perMinute(20)->by($request->user()?->id ?: $request->ip())
            ->response(fn () => response()->json([
                'reply' => "You're sending messages a little fast 🌱 Please wait a moment and try again.",
                'message' => 'Too many requests. Please wait a minute.', 'products' => [], 'source' => 'limit',
            ], 429)));

        // Data every storefront page needs (computed once per request)
        View::composer('*', function ($view) {
            $shared = once(function () {
                $uid = auth()->id();
                return [
                    'cartCount'     => $uid ? (int) CartItem::whereHas('cart', fn ($q) => $q->where('user_id', $uid))->sum('quantity') : 0,
                    'wishlistIds'   => $uid ? Wishlist::where('user_id', $uid)->pluck('product_id')->all() : [],
                    'storeDiscount' => (int) Setting::get('store_discount_percent', 0),
                ];
            });
            $view->with($shared);
        });
    }
}
