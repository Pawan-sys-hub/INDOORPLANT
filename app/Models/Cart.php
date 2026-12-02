<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cart extends Model
{
    protected $fillable = ['user_id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(CartItem::class);
    }

    public function getSubtotalAttribute(): float
    {
        return $this->items->sum(fn ($item) => $item->line_total);
    }

    public function getTotalItemsAttribute(): int
    {
        return $this->items->sum('quantity');
    }

    /**
     * Single source of truth for cart pricing (used by cart page, checkout and order creation).
     * Returns [subtotal, discountPct, discount, total].
     */
    public function totals(): array
    {
        $subtotal    = $this->subtotal;
        $discountPct = (int) Setting::get('store_discount_percent', 0);
        $discount    = round($subtotal * $discountPct / 100);
        return [
            'subtotal'    => $subtotal,
            'discountPct' => $discountPct,
            'discount'    => $discount,
            'total'       => $subtotal - $discount,
        ];
    }

    /** Remove items whose product was deleted/deactivated, and clamp quantities to stock. */
    public function sanitize(): array
    {
        $notes = [];
        foreach ($this->items as $item) {
            if (!$item->product || $item->product->status !== 'active' || !$item->product->isInStock()) {
                $notes[] = ($item->product->name ?? 'An item') . ' is no longer available and was removed.';
                $item->delete();
            } elseif ($item->quantity > $item->product->stock_quantity) {
                $item->update(['quantity' => $item->product->stock_quantity]);
                $notes[] = "Only {$item->product->stock_quantity} of {$item->product->name} left — quantity adjusted.";
            }
        }
        if ($notes) {
            $this->load('items.product.category');
        }
        return $notes;
    }
}
