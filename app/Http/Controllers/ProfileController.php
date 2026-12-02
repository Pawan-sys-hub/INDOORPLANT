<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function index()
    {
        $user  = auth()->user();
        $stats = [
            'orders'   => $user->orders()->count(),
            'spent'    => $user->orders()->where('payment_status', 'paid')->sum('total_amount'),
            'wishlist' => $user->wishlist()->count(),
            'reviews'  => $user->reviews()->count(),
        ];
        return view('profile.index', compact('user', 'stats'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'name'    => 'required|string|max:100',
            'phone'   => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]{7,20}$/'],
            'address' => 'nullable|string|max:500',
        ], ['phone.regex' => 'Please enter a valid phone number.']);

        auth()->user()->update($request->only('name', 'phone', 'address'));

        return back()->with('success', 'Profile updated successfully.');
    }

    public function orders()
    {
        $orders = Order::where('user_id', auth()->id())->with('items')->latest()->paginate(10);
        return view('profile.orders', compact('orders'));
    }

    public function orderDetail(Order $order)
    {
        abort_if($order->user_id !== auth()->id(), 403);
        $order->load('items.product');
        return view('profile.order-detail', compact('order'));
    }
}
