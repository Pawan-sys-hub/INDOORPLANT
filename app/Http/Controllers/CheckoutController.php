<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function index()
    {
        $cart = Cart::where('user_id', auth()->id())->with('items.product.category')->first();
        $notes = $cart ? $cart->sanitize() : [];

        if (!$cart || $cart->items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', $notes ? implode(' ', $notes) : 'Your cart is empty.');
        }
        if ($notes) {
            session()->now('error', implode(' ', $notes));
        }

        return view('checkout.index', array_merge(['cart' => $cart, 'user' => auth()->user()], $cart->totals()));
    }

    public function store(Request $request)
    {
        $request->validate([
            'full_name'      => 'required|string|max:100',
            'email'          => 'required|email|max:150',
            'phone'          => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{7,20}$/'],
            'address'        => 'required|string|max:500',
            'notes'          => 'nullable|string|max:500',
            'payment_method' => 'required|in:esewa,cod',
        ], ['phone.regex' => 'Please enter a valid phone number.']);

        $cart = Cart::where('user_id', auth()->id())->with('items.product')->first();

        if (!$cart || $cart->items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        try {
            $order = DB::transaction(function () use ($request, $cart) {
                // Lock product rows so two customers can't buy the last plant at the same time
                $products = Product::whereIn('id', $cart->items->pluck('product_id'))->lockForUpdate()->get()->keyBy('id');

                foreach ($cart->items as $item) {
                    $p = $products[$item->product_id] ?? null;
                    if (!$p || $p->status !== 'active' || $p->stock_quantity < $item->quantity) {
                        $name = $p->name ?? 'An item';
                        $left = $p->stock_quantity ?? 0;
                        throw ValidationException::withMessages(['cart' => "{$name} only has {$left} left in stock. Please update your cart."]);
                    }
                    $item->setRelation('product', $p);
                }

                $t = $cart->totals();

                $order = Order::create([
                    'user_id'        => auth()->id(),
                    'order_number'   => 'GN-' . strtoupper(Str::random(8)),
                    'full_name'      => $request->full_name,
                    'email'          => $request->email,
                    'phone'          => $request->phone,
                    'address'        => $request->address,
                    'notes'          => $request->notes,
                    'subtotal'       => $t['subtotal'],
                    'discount_amount'=> $t['discount'],
                    'total_amount'   => $t['total'],
                    'order_status'   => 'pending',
                    'payment_status' => 'unpaid',
                    'payment_method' => $request->payment_method,
                    'esewa_transaction_uuid' => $request->payment_method === 'esewa' ? (string) Str::uuid() : null,
                ]);

                foreach ($cart->items as $item) {
                    OrderItem::create([
                        'order_id'     => $order->id,
                        'product_id'   => $item->product_id,
                        'product_name' => $item->product->name,
                        'unit_price'   => $item->product->effective_price,
                        'quantity'     => $item->quantity,
                        'line_total'   => $item->line_total,
                    ]);
                    // Reserve stock now; it is returned if the order is cancelled.
                    $item->product->decrement('stock_quantity', $item->quantity);
                }

                // The order now holds the items; payment can be retried from the order page.
                CartItem::where('cart_id', $cart->id)->delete();

                // Save delivery details to profile for next time
                $user = auth()->user();
                $user->fill([
                    'phone'   => $user->phone ?: $request->phone,
                    'address' => $user->address ?: $request->address,
                ])->save();

                return $order;
            });
        } catch (ValidationException $e) {
            return redirect()->route('cart.index')->with('error', collect($e->errors())->flatten()->first());
        }

        if ($request->payment_method === 'esewa') {
            return redirect()->route('payment.esewa.initiate', ['order' => $order->id]);
        }

        return redirect()->route('orders.confirm', $order->id)
                         ->with('success', 'Order placed! Our team will contact you for delivery.');
    }
}
