<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    public const STATUSES = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];

    /** Steps shown in the customer's tracking timeline. */
    public const TIMELINE = [
        'pending'    => ['Order placed', 'bi-receipt'],
        'processing' => ['Processing', 'bi-box-seam'],
        'shipped'    => ['Out for delivery', 'bi-truck'],
        'delivered'  => ['Delivered', 'bi-house-check'],
    ];

    protected $fillable = [
        'user_id', 'order_number', 'full_name', 'email', 'phone', 'address',
        'subtotal', 'discount_amount', 'total_amount',
        'order_status', 'payment_status', 'payment_method',
        'esewa_transaction_uuid', 'esewa_ref_id', 'notes',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getStatusBadgeAttribute(): string
    {
        return match($this->order_status) {
            'pending'   => 'warning',
            'processing'=> 'info',
            'shipped'   => 'primary',
            'delivered' => 'success',
            'cancelled' => 'danger',
            default     => 'secondary',
        };
    }

    public function getPaymentBadgeAttribute(): string
    {
        return match($this->payment_status) {
            'paid'   => 'success',
            'unpaid' => 'warning',
            'failed' => 'danger',
            default  => 'secondary',
        };
    }

    public function isCancelled(): bool
    {
        return $this->order_status === 'cancelled';
    }

    /** Customers may cancel only before the order ships and before it is paid online. */
    public function canBeCancelledByCustomer(): bool
    {
        return in_array($this->order_status, ['pending', 'processing'], true) && $this->payment_status !== 'paid';
    }

    public function canRetryPayment(): bool
    {
        return $this->payment_method === 'esewa'
            && $this->payment_status !== 'paid'
            && !$this->isCancelled();
    }

    /**
     * Cancel the order and put its reserved stock back on the shelf.
     * Stock is reserved when the order is placed (see CheckoutController).
     */
    public function cancel(): void
    {
        if ($this->isCancelled()) {
            return;
        }

        DB::transaction(function () {
            $this->loadMissing('items.product');
            foreach ($this->items as $item) {
                $item->product?->increment('stock_quantity', $item->quantity);
            }
            $this->update(['order_status' => 'cancelled']);
        });
    }
}
