<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with('user')->latest();

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('order_number', 'like', "%{$q}%")
                    ->orWhere('full_name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            });
        }

        if ($request->filled('payment')) {
            $query->where('payment_status', $request->payment);
        }

        if ($request->filled('status')) {
            $query->where('order_status', $request->status);
        }

        $orders = $query->paginate(15)->appends($request->query());
        return view('admin.orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        $order->load('items', 'user');
        return view('admin.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $request->validate([
            'order_status' => 'required|in:' . implode(',', Order::STATUSES),
        ]);

        if ($order->isCancelled()) {
            return back()->with('error', 'Cancelled orders cannot be changed (their stock has already been returned).');
        }

        if ($request->order_status === 'cancelled') {
            $order->cancel(); // returns reserved stock
            return back()->with('success', 'Order cancelled and stock restored.');
        }

        $order->update(['order_status' => $request->order_status]);
        return back()->with('success', 'Order status updated.');
    }

    public function markAsPaid(Order $order)
    {
        if ($order->isCancelled()) {
            return back()->with('error', 'Cannot mark a cancelled order as paid.');
        }
        $order->update([
            'payment_status' => 'paid',
            'order_status'   => $order->order_status === 'pending' ? 'processing' : $order->order_status,
        ]);
        return back()->with('success', 'Order marked as paid.');
    }
}
