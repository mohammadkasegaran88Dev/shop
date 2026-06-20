# راهنمای پیاده‌سازی Checkout System

## 📋 مراحل پیاده‌سازی

### مرحله 1: اجرای Migrations
```bash
php artisan migrate
```

این فرمان جداول زیر را آپدیت می‌کند:
- ✅ `products`: افزودن `track_quantity` و `low_stock_alert`
- ✅ `orders`: افزودن `session_id`, `shipping_address`, `payment_method`, `notes`
- ✅ `order_items`: افزودن `price`, `subtotal`

### مرحله 2: ثبت Service‌ها در Service Container

فایل: `app/Providers/AppServiceProvider.php`

```php
public function register(): void
{
    // ثبت CheckoutService
    $this->app->singleton(CheckoutService::class, function ($app) {
        return new CheckoutService(
            $app->make(CartRepository::class),
            $app->make(OrderRepository::class),
            $app->make(ProductRepository::class),
        );
    });
}
```

### مرحله 3: ثبت Routes

فایل: `routes/api.php`

```php
Route::post('/checkout', [CheckoutController::class, 'checkout'])->middleware('auth:sanctum');
Route::delete('/checkout/{order}', [CheckoutController::class, 'cancel'])->middleware('auth:sanctum');
```

### مرحله 4: اضافه کردن Event Listener

وقتی سفارش تایید می‌شود، می‌توانید رویدادهایی را dispatch کنید:

```php
// در CheckoutController
OrderPlaced::dispatch($order);

// Listeners
- SendOrderConfirmationEmail
- NotifyAdminOfNewOrder
- UpdateInventory
- CreateShippingLabel
```

## 🔄 جریان کامل

```
1️⃣ کاربر محصولات را اضافه می‌کند
   └─ CartController::addItem()
   └─ محصول به جدول cart_items اضافه می‌شود

2️⃣ کاربر سبد خود را مشاهده می‌کند
   └─ CartController::show()
   └─ تمام آیتم‌ها با اطلاعات محصول بارگذاری می‌شوند

3️⃣ کاربر تایید نهایی را می‌زند
   └─ CheckoutController::checkout()
   └─ Validation: آدرس، روش پرداخت
   
4️⃣ CheckoutService::checkout() - Transaction شروع می‌شود
   
   ├─ validateStock()
   │  └─ بررسی: آیا موجودی برای هر محصول کافی است؟
   │  └─ اگر نه → Exception
   │
   ├─ createOrder()
   │  ├─ Order::create() → جدول orders
   │  └─ OrderItem::create() → جدول order_items
   │  └─ اطلاعات قیمت در زمان خریدار ثبت می‌شود
   │
   ├─ decrementProductStock()
   │  └─ Product::decrement('stock')
   │  └─ Atomic Update: یا درست شود یا اصلاً نشود
   │
   ├─ clearCart()
   │  └─ تمام آیتم‌های سبد حذف می‌شوند
   │
   └─ return $order
   
   ✅ اگر همه موفق: Commit Transaction
   ❌ اگر خطا: Rollback Transaction

5️⃣ OrderPlaced Event Dispatch
   └─ ایمیل تایید ارسال
   └─ مدیر آگاه می‌شود
   └─ برچسب حمل‌ونقل ایجاد می‌شود

6️⃣ Response برگشت داده می‌شود
   └─ Order Resource
   └─ تمام جزئیات سفارش
```

## ⚠️ موارد خاص

### الف) سبد میهمان (بدون لاگین)

```php
// در CheckoutService::getOrCreateCart()

if ($request->user()) {
    // کاربر وارد شده
    $cart = Cart::where('user_id', $request->user()->id)->first();
} else {
    // میهمان - استفاده از session
    $sessionId = $request->session()->getId();
    $cart = Cart::where('session_id', $sessionId)->first();
}
```

### ب) Merge Cart هنگام ورود

وقتی کاربر میهمان ورود می‌کند، سبد قدیم با سبد جدید merge می‌شود:

```php
// در LoginListener یا AuthController

event(new UserLoggedIn($user, $sessionId));

// CartService
public function mergeOnLogin(string $sessionId, int $userId): void
{
    $this->repo->mergeGuestCart($sessionId, $userId);
}
```

### ج) Race Condition - مثال بدی ❌

```php
// ❌ اشتباه - Race Condition!
$product = Product::find($id);
if ($product->stock >= $quantity) {
    $product->stock -= $quantity;
    $product->save();
}
// بین check و update، کاربر دیگری می‌تواند آخرین محصول را بخرد
```

### د) راه‌حل صحیح ✅

```php
// ✅ درست - Atomic!
$result = Product::where('id', $id)
    ->where('stock', '>=', $quantity)
    ->decrement('stock', $quantity);

if (!$result) {
    throw new Exception('موجودی کافی نیست');
}
```

## 🧪 تست کردن

### تست واحد - موجودی
```php
public function test_stock_decremented_on_checkout()
{
    $product = Product::factory()->create(['stock' => 5]);
    $cart = Cart::factory()->create()->items()->create([
        'product_id' => $product->id,
        'quantity' => 3,
    ]);

    $service = app(CheckoutService::class);
    $order = $service->checkout($cart, [
        'shipping_address' => 'Test',
        'payment_method' => 'cash_on_delivery',
    ]);

    $this->assertEquals(2, $product->fresh()->stock);
    $this->assertEquals('pending', $order->status);
}
```

### تست خطا - موجودی ناکافی
```php
public function test_checkout_fails_if_stock_insufficient()
{
    $product = Product::factory()->create(['stock' => 2]);
    $cart = Cart::factory()->create()->items()->create([
        'product_id' => $product->id,
        'quantity' => 5,  // بیشتر از موجودی
    ]);

    $service = app(CheckoutService::class);
    
    $this->expectException(Exception::class);
    $service->checkout($cart, [...]);
}
```

### تست تراکنش - Rollback
```php
public function test_transaction_rollback_on_failure()
{
    $initialStock = 10;
    $product = Product::factory()->create(['stock' => $initialStock]);
    
    try {
        // شبیه‌سازی خطا در createOrder
        // موجودی باید برگردان شود
    } catch (Exception $e) {
        // Transaction Rollback شد
    }
    
    $this->assertEquals($initialStock, $product->fresh()->stock);
}
```

## 📊 نظارت و بهتری

### 1. Logging
```php
Log::info('Order created', [
    'order_id' => $order->id,
    'user_id' => $order->user_id,
    'total' => $order->total_amount,
    'items_count' => count($order->items),
]);
```

### 2. Monitoring
- تعداد سفارش‌های ثابت شده روزانه
- میانگین قیمت سفارش
- نرخ لغو سفارش
- محصولات با موجودی کم

### 3. Alert
اگر محصول به موجودی کم رسید:
```php
if ($product->stock <= $product->low_stock_alert) {
    event(new ProductLowStock($product));
}
```
