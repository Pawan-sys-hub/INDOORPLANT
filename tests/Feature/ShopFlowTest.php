<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopFlowTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $attrs = []): Product
    {
        $cat = Category::firstOrCreate(['slug' => 'succulent'], ['name' => 'Succulent', 'icon' => '🌵']);
        return Product::create(array_merge([
            'category_id' => $cat->id, 'name' => 'Jade Plant ' . uniqid(), 'price' => 500,
            'stock_quantity' => 10, 'status' => 'active', 'light' => 'Bright', 'water' => 'Bi-weekly', 'difficulty' => 'Easy',
        ], $attrs));
    }

    private function checkout(User $user, string $method = 'cod')
    {
        return $this->actingAs($user)->post('/checkout', [
            'full_name' => 'Test', 'email' => 'test@example.com', 'phone' => '9800000000',
            'address' => 'Kathmandu', 'payment_method' => $method,
        ]);
    }

    public function test_public_pages_load(): void
    {
        $p = $this->product(['is_featured' => true]);
        foreach (['/', '/products', '/products?sort=popular&in_stock=1', '/search?q=jade', '/plant-finder', '/plant-doctor', "/products/{$p->slug}"] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_search_does_not_leak_inactive_products(): void
    {
        $this->product(['name' => 'Hidden Cactus', 'status' => 'inactive', 'description' => 'secret']);
        $this->get('/search?q=secret')->assertOk()->assertDontSee('Hidden Cactus');
    }

    public function test_cart_and_order_use_sale_price(): void
    {
        $user = User::factory()->create();
        $p = $this->product(['price' => 500, 'discount_price' => 400]);

        $this->actingAs($user)->postJson('/cart/add', ['product_id' => $p->id, 'quantity' => 2])
            ->assertOk()->assertJson(['ok' => true, 'cart_count' => 2]);

        $this->checkout($user)->assertRedirect();

        $order = Order::latest('id')->first();
        $this->assertEquals(800, $order->total_amount);
        $this->assertEquals(400, $order->items->first()->unit_price);
    }

    public function test_store_discount_is_applied(): void
    {
        Setting::set('store_discount_percent', 10);
        $user = User::factory()->create();
        $p = $this->product(['price' => 1000]);
        $this->actingAs($user)->post('/cart/add', ['product_id' => $p->id, 'quantity' => 1]);

        $this->checkout($user);
        $this->assertEquals(900, Order::latest('id')->first()->total_amount);
    }

    public function test_cod_order_reserves_stock_and_cancel_restores_it_once(): void
    {
        $user = User::factory()->create();
        $p = $this->product(['stock_quantity' => 5]);
        $this->actingAs($user)->post('/cart/add', ['product_id' => $p->id, 'quantity' => 3]);

        $this->checkout($user)->assertRedirect();
        $order = Order::latest('id')->first();
        $this->assertSame(2, $p->fresh()->stock_quantity);
        $this->assertSame(0, CartItem::count());

        $this->actingAs($user)->post("/orders/{$order->id}/cancel")->assertRedirect();
        $this->actingAs($user)->post("/orders/{$order->id}/cancel"); // second click must not restore again
        $this->assertSame('cancelled', $order->fresh()->order_status);
        $this->assertSame(5, $p->fresh()->stock_quantity);
    }

    public function test_cannot_order_more_than_stock(): void
    {
        $user = User::factory()->create();
        $p = $this->product(['stock_quantity' => 2]);
        $cart = Cart::create(['user_id' => $user->id]);
        CartItem::create(['cart_id' => $cart->id, 'product_id' => $p->id, 'quantity' => 2]);
        $p->update(['stock_quantity' => 1]); // someone else bought one meanwhile

        $this->checkout($user)->assertRedirect('/cart');
        $this->assertSame(0, Order::count());
        $this->assertSame(1, $p->fresh()->stock_quantity);
    }

    public function test_buy_now_goes_to_checkout(): void
    {
        $user = User::factory()->create();
        $p = $this->product();
        $this->actingAs($user)->post('/cart/add', ['product_id' => $p->id, 'quantity' => 1, 'buy_now' => 1])
            ->assertRedirect('/checkout');
    }

    public function test_users_cannot_see_or_cancel_others_orders(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $p = $this->product();
        $this->actingAs($owner)->post('/cart/add', ['product_id' => $p->id, 'quantity' => 1]);
        $this->checkout($owner);
        $order = Order::latest('id')->first();

        $this->actingAs($other)->get("/profile/orders/{$order->id}")->assertForbidden();
        $this->actingAs($other)->post("/orders/{$order->id}/cancel")->assertForbidden();
    }

    public function test_only_buyers_can_review(): void
    {
        $user = User::factory()->create();
        $p = $this->product();

        $this->actingAs($user)->post("/products/{$p->id}/reviews", ['rating' => 5, 'comment' => 'Nice'])->assertSessionHas('error');
        $this->assertSame(0, $p->reviews()->count());

        $this->actingAs($user)->post('/cart/add', ['product_id' => $p->id, 'quantity' => 1]);
        $this->checkout($user);
        $this->actingAs($user)->post("/products/{$p->id}/reviews", ['rating' => 4, 'comment' => 'Nice']);
        $this->actingAs($user)->post("/products/{$p->id}/reviews", ['rating' => 5, 'comment' => 'Even better']); // updates, no duplicate

        $this->assertSame(1, $p->reviews()->count());
        $this->assertSame(5, (int) $p->reviews()->first()->rating);
    }

    public function test_wishlist_toggle(): void
    {
        $user = User::factory()->create();
        $p = $this->product();

        $this->actingAs($user)->postJson("/wishlist/{$p->id}")->assertJson(['added' => true, 'count' => 1]);
        $this->actingAs($user)->get('/wishlist')->assertSee($p->name);
        $this->actingAs($user)->postJson("/wishlist/{$p->id}")->assertJson(['added' => false, 'count' => 0]);
    }

    public function test_admin_cancel_restores_stock_and_locks_order(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();
        $p = $this->product(['stock_quantity' => 4]);
        $this->actingAs($user)->post('/cart/add', ['product_id' => $p->id, 'quantity' => 2]);
        $this->checkout($user);
        $order = Order::latest('id')->first();

        $this->actingAs($admin)->post("/admin/orders/{$order->id}/status", ['order_status' => 'cancelled']);
        $this->assertSame(4, $p->fresh()->stock_quantity);

        $this->actingAs($admin)->post("/admin/orders/{$order->id}/status", ['order_status' => 'shipped'])->assertSessionHas('error');
        $this->assertSame('cancelled', $order->fresh()->order_status);
    }

    public function test_admin_pages_require_admin(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin')->assertOk();
    }

    public function test_newsletter_subscribe(): void
    {
        $this->post('/newsletter', ['email' => 'Plant@Example.com'])->assertSessionHas('success');
        $this->post('/newsletter', ['email' => 'plant@example.com']);
        $this->assertDatabaseCount('newsletter_subscribers', 1);
    }
}
