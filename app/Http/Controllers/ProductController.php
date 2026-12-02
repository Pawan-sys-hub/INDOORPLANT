<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public const SORTS = [
        'newest'     => 'Newest First',
        'popular'    => 'Most Popular',
        'rating'     => 'Top Rated',
        'price_asc'  => 'Price: Low → High',
        'price_desc' => 'Price: High → Low',
        'name'       => 'Name: A → Z',
    ];

    public function index(Request $request)
    {
        $query = Product::active()->forCards();

        if ($request->filled('category')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $request->category));
        }
        if ($request->filled('min_price')) {
            $query->whereRaw('COALESCE(NULLIF(discount_price, 0), price) >= ?', [(float) $request->min_price]);
        }
        if ($request->filled('max_price')) {
            $query->whereRaw('COALESCE(NULLIF(discount_price, 0), price) <= ?', [(float) $request->max_price]);
        }
        if ($request->filled('difficulty')) {
            $query->where('difficulty', 'like', '%' . $request->difficulty . '%');
        }
        if ($request->filled('light')) {
            $query->where('light', 'like', '%' . $request->light . '%');
        }
        if ($request->boolean('in_stock')) {
            $query->where('stock_quantity', '>', 0);
        }
        if ($request->boolean('on_sale')) {
            $query->whereNotNull('discount_price')->whereColumn('discount_price', '<', 'price')->where('discount_price', '>', 0);
        }

        $sort = array_key_exists($request->get('sort'), self::SORTS) ? $request->get('sort') : 'newest';
        match ($sort) {
            'price_asc'  => $query->orderByRaw('COALESCE(NULLIF(discount_price, 0), price) asc'),
            'price_desc' => $query->orderByRaw('COALESCE(NULLIF(discount_price, 0), price) desc'),
            'popular'    => $query->withSum('orderItems as sold', 'quantity')->orderByDesc('sold')->orderByDesc('is_featured'),
            'rating'     => $query->orderByDesc('reviews_avg_rating')->orderByDesc('reviews_count'),
            'name'       => $query->orderBy('name'),
            default      => $query->latest(),
        };

        $products   = $query->paginate(12)->withQueryString();
        $categories = Category::withCount(['products' => fn ($q) => $q->active()])->get();
        $currentCategory = $categories->firstWhere('slug', $request->category);
        $sorts = self::SORTS;

        return view('products.index', compact('products', 'categories', 'sort', 'sorts', 'currentCategory'));
    }

    public function show(string $slug)
    {
        $product = Product::active()->where('slug', $slug)
            ->with(['category', 'reviews' => fn ($q) => $q->with('user')->latest()])
            ->firstOrFail();

        $related = Product::active()->forCards()
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->inRandomOrder()->take(4)->get();

        $userReview  = auth()->check() ? $product->reviews->firstWhere('user_id', auth()->id()) : null;
        $canReview   = auth()->check() && auth()->user()->hasPurchased($product->id);
        $ratingBreakdown = collect(range(5, 1))->mapWithKeys(fn ($r) => [$r => $product->reviews->where('rating', $r)->count()]);

        return view('products.show', compact('product', 'related', 'userReview', 'canReview', 'ratingBreakdown'));
    }

    public function search(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $products = Product::active()->forCards()
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%")
                    ->orWhereHas('category', fn ($c) => $c->where('name', 'like', "%{$q}%"));
            }))
            ->orderByRaw('CASE WHEN name LIKE ? THEN 0 ELSE 1 END', ["%{$q}%"])
            ->paginate(12)
            ->withQueryString();

        return view('products.search', compact('products', 'q'));
    }

    /** JSON endpoint for the navbar live-search dropdown. */
    public function suggest(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $results = Product::active()
            ->where(fn ($sub) => $sub->where('name', 'like', "%{$q}%")->orWhere('description', 'like', "%{$q}%"))
            ->orderByRaw('CASE WHEN name LIKE ? THEN 0 ELSE 1 END', ["{$q}%"])
            ->take(6)->get()
            ->map(fn ($p) => [
                'name'  => $p->name,
                'url'   => route('products.show', $p->slug),
                'image' => $p->image_url,
                'price' => 'Rs. ' . number_format($p->effective_price),
            ]);

        return response()->json($results);
    }
}
