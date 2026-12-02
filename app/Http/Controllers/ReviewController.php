<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, Product $product)
    {
        $data = $request->validate([
            'rating'  => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        if (!auth()->user()->hasPurchased($product->id)) {
            return back()->with('error', 'Only customers who ordered this plant can review it.');
        }

        Review::updateOrCreate(
            ['product_id' => $product->id, 'user_id' => auth()->id()],
            $data
        );

        return redirect()->to(route('products.show', $product->slug) . '#reviews')->with('success', 'Thanks for your review!');
    }

    public function destroy(Review $review)
    {
        abort_if($review->user_id !== auth()->id() && !auth()->user()->isAdmin(), 403);
        $slug = $review->product->slug;
        $review->delete();
        return redirect()->to(route('products.show', $slug) . '#reviews')->with('success', 'Review deleted.');
    }
}
