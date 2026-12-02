<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index()
    {
        $products = Product::forCards()
            ->whereIn('id', Wishlist::where('user_id', auth()->id())->select('product_id'))
            ->get();

        return view('wishlist.index', compact('products'));
    }

    public function toggle(Request $request, Product $product)
    {
        $existing = Wishlist::where('user_id', auth()->id())->where('product_id', $product->id)->first();

        if ($existing) {
            $existing->delete();
            $added = false;
        } else {
            Wishlist::create(['user_id' => auth()->id(), 'product_id' => $product->id]);
            $added = true;
        }

        $message = $added ? "Saved '{$product->name}' to your wishlist." : "Removed '{$product->name}' from your wishlist.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true, 'added' => $added, 'message' => $message,
                'count' => Wishlist::where('user_id', auth()->id())->count(),
            ]);
        }

        return back()->with('success', $message);
    }
}
