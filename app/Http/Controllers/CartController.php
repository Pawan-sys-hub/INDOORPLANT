<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\Request;

class CartController extends Controller
{
    private function getOrCreateCart(): Cart
    {
        return Cart::firstOrCreate(['user_id' => auth()->id()]);
    }

    public function index()
    {
        $cart  = Cart::where('user_id', auth()->id())->with('items.product.category')->first();
        $notes = $cart ? $cart->sanitize() : [];
        $totals = $cart ? $cart->totals() : ['subtotal' => 0, 'discountPct' => 0, 'discount' => 0, 'total' => 0];

        if ($notes) {
            session()->now('error', implode(' ', $notes));
        }

        return view('cart.index', array_merge(['cart' => $cart], $totals));
    }

    public function add(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity'   => 'required|integer|min:1|max:99',
        ]);

        $product = Product::active()->findOrFail($request->product_id);

        if (!$product->isInStock()) {
            return $this->respond($request, false, 'Sorry, this product is out of stock.');
        }

        $cart = $this->getOrCreateCart();
        $item = CartItem::firstOrNew(['cart_id' => $cart->id, 'product_id' => $product->id]);
        $wanted = ($item->exists ? $item->quantity : 0) + (int) $request->quantity;
        $item->quantity = min($wanted, $product->stock_quantity);
        $item->save();

        if ($request->boolean('buy_now')) {
            return redirect()->route('checkout.index');
        }

        $msg = $wanted > $product->stock_quantity
            ? "Only {$product->stock_quantity} of '{$product->name}' available — added the maximum."
            : "'{$product->name}' added to cart!";

        return $this->respond($request, true, $msg);
    }

    public function update(Request $request, CartItem $cartItem)
    {
        $this->authorizeCartItem($cartItem);
        $request->validate(['quantity' => 'required|integer|min:1|max:99']);

        $cartItem->update(['quantity' => min($request->quantity, $cartItem->product->stock_quantity)]);

        return redirect()->route('cart.index')->with('success', 'Cart updated.');
    }

    public function remove(CartItem $cartItem)
    {
        $this->authorizeCartItem($cartItem);
        $cartItem->delete();
        return redirect()->route('cart.index')->with('success', 'Item removed from cart.');
    }

    private function respond(Request $request, bool $ok, string $message)
    {
        if ($request->expectsJson()) {
            $count = (int) CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity');
            return response()->json(['ok' => $ok, 'message' => $message, 'cart_count' => $count], $ok ? 200 : 422);
        }
        return back()->with($ok ? 'success' : 'error', $message);
    }

    private function authorizeCartItem(CartItem $item): void
    {
        $cart = Cart::where('user_id', auth()->id())->firstOrFail();
        if ($item->cart_id !== $cart->id) {
            abort(403);
        }
    }
}
