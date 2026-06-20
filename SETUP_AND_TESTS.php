<?php

/**
 * نمونه AppServiceProvider تنظیم شده
 * 
 * فایل: app/Providers/AppServiceProvider.php
 */

namespace App\Providers;

use App\Repositories\CartRepository;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use App\Services\CheckoutService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * ثبت Services در Container
     */
    public function register(): void
    {
        // ثبت CheckoutService با Dependencies
        $this->app->singleton(CheckoutService::class, function ($app) {
            return new CheckoutService(
                $app->make(CartRepository::class),
                $app->make(OrderRepository::class),
                $app->make(ProductRepository::class),
            );
        });

        // ثبت Repositories (اگر singleton نیستند)
        $this->app->singleton(CartRepository::class);
        $this->app->singleton(OrderRepository::class);
        $this->app->singleton(ProductRepository::class);
    }

    /**
     * Boot Services
     */
    public function boot(): void
    {
        //
    }
}

/*
═══════════════════════════════════════════════════════════════════════════

مثال Routes (routes/api.php):

═══════════════════════════════════════════════════════════════════════════
*/

// Route::middleware(['auth:sanctum'])->group(function () {
//
//     // Cart Routes
//     Route::prefix('cart')->controller(CartController::class)->group(function () {
//         Route::get('/', 'show');
//         Route::post('/items', 'addItem');
//         Route::put('/items/{item}', 'updateItem');
//         Route::delete('/items/{item}', 'removeItem');
//         Route::delete('/', 'clear');
//     });
//
//     // Checkout Routes
//     Route::prefix('checkout')->controller(CheckoutController::class)->group(function () {
//         Route::post('/', 'checkout');
//         Route::delete('{order}', 'cancel');
//     });
//
//     // Orders Routes
//     Route::prefix('orders')->controller(OrderController::class)->group(function () {
//         Route::get('/', 'index');
//         Route::get('{order}', 'show');
//     });
// });

/*
═══════════════════════════════════════════════════════════════════════════

نمونه Test Cases (tests/Feature/CheckoutTest.php):

═══════════════════════════════════════════════════════════════════════════
*/

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private CheckoutService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(CheckoutService::class);
    }

    /**
     * تست موفق Checkout
     */
    public function test_successful_checkout_creates_order_and_decrements_stock()
    {
        // Arrange
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'stock' => 10,
            'track_quantity' => true,
            'price' => 100000,
        ]);
        $cart = Cart::factory()->for($user)->create();
        CartItem::factory()->for($cart)->for($product)->create(['quantity' => 3]);

        // Act
        $order = $this->service->checkout($cart, [
            'shipping_address' => 'تهران، خیابان فردوسی',
            'payment_method' => 'credit_card',
        ]);

        // Assert
        $this->assertInstanceOf(Order::class, $order);
        $this->assertEquals('pending', $order->status);
        $this->assertEquals(300000, $order->total_amount); // 3 * 100000
        $this->assertEquals(7, $product->fresh()->stock); // 10 - 3
        $this->assertEmpty($cart->fresh()->items);
    }

    /**
     * تست خطا: موجودی ناکافی
     */
    public function test_checkout_fails_if_stock_insufficient()
    {
        // Arrange
        $product = Product::factory()->create([
            'stock' => 2,
            'track_quantity' => true,
        ]);
        $cart = Cart::factory()->create();
        CartItem::factory()->for($cart)->for($product)->create(['quantity' => 5]);

        // Act & Assert
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('محصول');

        $this->service->checkout($cart, [
            'shipping_address' => 'Test',
            'payment_method' => 'cash_on_delivery',
        ]);

        // Verify: stock unchanged
        $this->assertEquals(2, $product->fresh()->stock);
        // Verify: cart items still there
        $this->assertEquals(1, $cart->fresh()->items->count());
    }

    /**
     * تست: سبد خالی
     */
    public function test_checkout_fails_if_cart_is_empty()
    {
        $cart = Cart::factory()->create();

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('خالی');

        $this->service->checkout($cart, [
            'shipping_address' => 'Test',
            'payment_method' => 'cash_on_delivery',
        ]);
    }

    /**
     * تست Race Condition
     */
    public function test_race_condition_only_one_succeeds()
    {
        $product = Product::factory()->create(['stock' => 3]);

        // User A: Want 3
        $cartA = Cart::factory()->create();
        CartItem::factory()->for($cartA)->for($product)->create(['quantity' => 3]);

        // User B: Want 3
        $cartB = Cart::factory()->create();
        CartItem::factory()->for($cartB)->for($product)->create(['quantity' => 3]);

        // User A succeeds
        $orderA = $this->service->checkout($cartA, [
            'shipping_address' => 'A',
            'payment_method' => 'cash_on_delivery',
        ]);
        $this->assertNotNull($orderA);
        $this->assertEquals(0, $product->fresh()->stock);

        // User B fails
        $this->expectException(\Exception::class);
        $this->service->checkout($cartB, [
            'shipping_address' => 'B',
            'payment_method' => 'cash_on_delivery',
        ]);

        // Verify: only one order created
        $this->assertEquals(1, Order::count());
        // Verify: User B's cart still intact
        $this->assertEquals(1, $cartB->fresh()->items->count());
    }

    /**
     * تست Cancel Order
     */
    public function test_cancel_order_restores_stock()
    {
        // Create order
        $product = Product::factory()->create(['stock' => 5]);
        $cart = Cart::factory()->create();
        CartItem::factory()->for($cart)->for($product)->create(['quantity' => 3]);
        $order = $this->service->checkout($cart, [
            'shipping_address' => 'Test',
            'payment_method' => 'cash_on_delivery',
        ]);

        // Verify stock decreased
        $this->assertEquals(2, $product->fresh()->stock);

        // Cancel order
        $this->service->cancelOrder($order->fresh());

        // Verify stock restored
        $this->assertEquals(5, $product->fresh()->stock);
        // Verify status
        $this->assertEquals('cancelled', $order->fresh()->status);
    }

    /**
     * تست Multiple Items
     */
    public function test_checkout_with_multiple_items()
    {
        $product1 = Product::factory()->create(['stock' => 10, 'price' => 100000]);
        $product2 = Product::factory()->create(['stock' => 20, 'price' => 50000]);

        $cart = Cart::factory()->create();
        CartItem::factory()->for($cart)->for($product1)->create(['quantity' => 2]);
        CartItem::factory()->for($cart)->for($product2)->create(['quantity' => 3]);

        $order = $this->service->checkout($cart, [
            'shipping_address' => 'Test',
            'payment_method' => 'credit_card',
        ]);

        // 2*100000 + 3*50000 = 350000
        $this->assertEquals(350000, $order->total_amount);
        // Stock decreased
        $this->assertEquals(8, $product1->fresh()->stock);
        $this->assertEquals(17, $product2->fresh()->stock);
        // Order has 2 items
        $this->assertEquals(2, $order->items->count());
    }

    /**
     * تست: Product بدون Track Quantity
     */
    public function test_checkout_with_untracked_product()
    {
        $product = Product::factory()->create([
            'track_quantity' => false,
            'stock' => 999999, // Unlimited
        ]);

        $cart = Cart::factory()->create();
        CartItem::factory()->for($cart)->for($product)->create(['quantity' => 1000000]);

        // Should succeed (no stock check)
        $order = $this->service->checkout($cart, [
            'shipping_address' => 'Test',
            'payment_method' => 'cash_on_delivery',
        ]);

        $this->assertNotNull($order);
        // Stock unchanged
        $this->assertEquals(999999, $product->fresh()->stock);
    }

    /**
     * تست: Session Cart (میهمان)
     */
    public function test_checkout_guest_cart_uses_session_id()
    {
        $product = Product::factory()->create(['stock' => 10]);
        $cart = Cart::factory()->create(['user_id' => null, 'session_id' => 'guest-123']);
        CartItem::factory()->for($cart)->for($product)->create(['quantity' => 2]);

        $order = $this->service->checkout($cart, [
            'shipping_address' => 'Test Address',
            'payment_method' => 'cash_on_delivery',
        ]);

        $this->assertNull($order->user_id);
        $this->assertEquals('guest-123', $order->session_id);
    }
}

/*
═══════════════════════════════════════════════════════════════════════════

نحوه اجرای Tests:

php artisan test tests/Feature/CheckoutTest.php

یا برای یک تست مشخص:

php artisan test tests/Feature/CheckoutTest.php --filter test_successful_checkout_creates_order_and_decrements_stock

═══════════════════════════════════════════════════════════════════════════
*/
