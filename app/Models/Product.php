<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Product extends Model
{
    protected $fillable = [
        'category_id', 'name', 'slug', 'description',
        'price', 'discount_price', 'stock_quantity',
        'image_path', 'is_featured', 'status',
        'light', 'water', 'difficulty',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'price' => 'decimal:2',
        'discount_price' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($product) {
            if (empty($product->slug)) {
                $product->slug = static::uniqueSlug($product->name);
            }
        });
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'plant';
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function wishlists()
    {
        return $this->hasMany(Wishlist::class);
    }

    public function getImageUrlAttribute(): string
    {
        if (!$this->image_path) {
            return 'https://placehold.co/600x600/E8F5E9/2E7D32?text=' . urlencode($this->name);
        }
        if (str_starts_with($this->image_path, 'http')) {
            return $this->image_path;
        }
        if (str_starts_with($this->image_path, 'images/')) {
            return asset($this->image_path);
        }
        return asset('storage/' . $this->image_path);
    }

    /** Price a customer actually pays per unit (sale price if set and lower). */
    public function getEffectivePriceAttribute(): float
    {
        if ($this->discount_price !== null && (float) $this->discount_price > 0 && (float) $this->discount_price < (float) $this->price) {
            return (float) $this->discount_price;
        }
        return (float) $this->price;
    }

    public function getIsOnSaleAttribute(): bool
    {
        return $this->effective_price < (float) $this->price;
    }

    public function getSalePercentAttribute(): int
    {
        return $this->is_on_sale ? (int) round((1 - $this->effective_price / (float) $this->price) * 100) : 0;
    }

    /** Average rating; uses withAvg() value when eager-loaded to avoid N+1. */
    public function getAverageRatingAttribute(): float
    {
        $avg = $this->attributes['reviews_avg_rating'] ?? ($this->relationLoaded('reviews') ? $this->reviews->avg('rating') : $this->reviews()->avg('rating'));
        return round((float) $avg, 1);
    }

    public function getRatingCountAttribute(): int
    {
        return (int) ($this->attributes['reviews_count'] ?? ($this->relationLoaded('reviews') ? $this->reviews->count() : $this->reviews()->count()));
    }

    public function isInStock(): bool
    {
        return $this->stock_quantity > 0;
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    /** Eager-load what product cards need (category + rating aggregates). */
    public function scopeForCards(Builder $query): Builder
    {
        return $query->with('category')->withAvg('reviews', 'rating')->withCount('reviews');
    }

    /** Short plain-text summary used by the AI assistant. */
    public function toAiContext(): string
    {
        $parts = [
            "{$this->name} (Rs. " . number_format($this->effective_price) . ')',
            'category: ' . ($this->category->name ?? '-'),
            'light: ' . ($this->light ?: '-'),
            'water: ' . ($this->water ?: '-'),
            'difficulty: ' . ($this->difficulty ?: '-'),
            $this->isInStock() ? "in stock ({$this->stock_quantity})" : 'OUT OF STOCK',
            'url: ' . route('products.show', $this->slug),
        ];
        return implode(' | ', $parts) . ($this->description ? "\n  " . Str::limit($this->description, 160) : '');
    }
}
