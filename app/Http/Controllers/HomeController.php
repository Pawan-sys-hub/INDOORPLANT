<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Models\Setting;

class HomeController extends Controller
{
    public function index()
    {
        $newArrivals  = Product::active()->forCards()->latest()->take(8)->get();
        $bestSellers  = Product::active()->forCards()->featured()->take(8)->get();
        $onSale       = Product::active()->forCards()->whereNotNull('discount_price')->whereColumn('discount_price', '<', 'price')->where('discount_price', '>', 0)->take(4)->get();
        $categories   = Category::withCount(['products' => fn ($q) => $q->active()])->get();
        $productCount = Product::active()->count();
        $heroImages   = Product::active()->featured()->whereNotNull('image_path')->take(4)->get();
        $testimonials = Review::with('user', 'product')->where('rating', '>=', 4)->whereNotNull('comment')->where('comment', '!=', '')->latest()->take(3)->get();

        $heroBanner   = Setting::get('hero_banner_image');
        $heroHeadline = Setting::get('hero_headline', 'Bring the Outdoors In');
        $heroSubtext  = Setting::get('hero_subtext', 'Premium indoor plants delivered to your door.');

        return view('home', compact(
            'newArrivals', 'bestSellers', 'onSale', 'categories', 'productCount', 'heroImages', 'testimonials',
            'heroBanner', 'heroHeadline', 'heroSubtext'
        ));
    }
}
