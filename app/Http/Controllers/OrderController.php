<?php

namespace App\Http\Controllers;

use App\Models\Order;

class OrderController extends Controller
{
    public function confirm(Order $order)
    {
        abort_if($order->user_id !== auth()->id(), 403);
        $order->load('items');
        return view('orders.confirm', compact('order'));
    }

    public function cancel(Order $order)
    {
        abort_if($order->user_id !== auth()->id(), 403);

        if (!$order->canBeCancelledByCustomer()) {
            return back()->with('error', 'This order can no longer be cancelled. Please contact us.');
        }

        $order->cancel();
        return back()->with('success', "Order {$order->order_number} has been cancelled.");
    }

    /** Switch a failed/unpaid eSewa order to cash on delivery. */
    public function switchToCod(Order $order)
    {
        abort_if($order->user_id !== auth()->id(), 403);

        if (!$order->canRetryPayment()) {
            return back()->with('error', 'This order cannot be changed.');
        }

        $order->update(['payment_method' => 'cod', 'payment_status' => 'unpaid', 'esewa_transaction_uuid' => null]);
        return redirect()->route('orders.confirm', $order)->with('success', 'Switched to Cash on Delivery. Our team will contact you.');
    }
}
