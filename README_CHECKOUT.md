# 🛒 Checkout System - Transaction & Stock Management

> **حل‌شده:** سفارش و کاهش موجودی در یک Transaction اتمی (All-or-Nothing)

## 📚 فایل‌های مرجع

### 1. 🏗️ معماری و طراحی
- **[CHECKOUT_ARCHITECTURE.md](CHECKOUT_ARCHITECTURE.md)** - معماری کامل System
- **[VISUAL_FLOWS.md](VISUAL_FLOWS.md)** - دیاگرام‌های بصری جریان‌ها
- **[SOLUTION_SUMMARY.md](SOLUTION_SUMMARY.md)** - خلاصه راه‌حل

### 2. 💻 پیاده‌سازی و کد
- **[CheckoutService.php](app/Services/CheckoutService.php)** - منطق اصلی Transaction
- **[CheckoutController.php](app/Http/Controllers/Api/CheckoutController.php)** - API Endpoints
- **[CheckoutRequest.php](app/Http/Requests/CheckoutRequest.php)** - Validation
- **[SETUP_AND_TESTS.php](SETUP_AND_TESTS.php)** - Setup و Test Cases

### 3. 🚀 راهنمای پیاده‌سازی
- **[IMPLEMENTATION_GUIDE.md](IMPLEMENTATION_GUIDE.md)** - مراحل نصب و استفاده
- **[CHECKOUT_ROUTES_EXAMPLE.md](CHECKOUT_ROUTES_EXAMPLE.md)** - مثال Routes

## 🎯 مشکل و حل

### مشکل ❌
```
کاربر سفارش میدهد:
- Order ثبت شد
- اما موجودی کاهش نیافت ❌

یا:
- موجودی کاهش یافت
- اما Order ثبت نشد ❌

→ Database ناسازگار ❌
```

### حل ✅
```php
DB::transaction(function () {
    // 1. Validate Stock
    // 2. Create Order
    // 3. Decrement Stock
    // 4. Clear Cart
    
    // اگر خطا → تمام Rollback
    // اگر موفق → تمام Commit
});
```

## 📋 فایل‌های ایجاد‌شده

### Services
```
✅ app/Services/CheckoutService.php
   - checkout() → Transaction
   - validateStock()
   - createOrder()
   - decrementProductStock()
   - cancelOrder()
```

### Controllers
```
✅ app/Http/Controllers/Api/CheckoutController.php
   - checkout() → POST /api/checkout
   - cancel() → DELETE /api/checkout/{order}
```

### Requests
```
✅ app/Http/Requests/CheckoutRequest.php
   - shipping_address
   - payment_method
   - notes
```

### Database Migrations
```
✅ database/migrations/2024_01_01_000000_add_stock_tracking_to_products.php
   - track_quantity
   - low_stock_alert

✅ database/migrations/2024_01_02_000000_add_price_fields_to_order_items.php
   - price
   - subtotal

✅ database/migrations/2024_01_03_000000_add_checkout_fields_to_orders.php
   - session_id
   - shipping_address
   - payment_method
   - notes
```

### Documentation
```
✅ CHECKOUT_ARCHITECTURE.md
✅ VISUAL_FLOWS.md
✅ SOLUTION_SUMMARY.md
✅ IMPLEMENTATION_GUIDE.md
✅ CHECKOUT_ROUTES_EXAMPLE.md
✅ SETUP_AND_TESTS.php
✅ README.md (this file)
```

## 🚀 شروع سریع

### مرحله 1: Migrations
```bash
php artisan migrate
```

### مرحله 2: Service Provider
```php
// app/Providers/AppServiceProvider.php
public function register(): void
{
    $this->app->singleton(CheckoutService::class, function ($app) {
        return new CheckoutService(
            $app->make(CartRepository::class),
            $app->make(OrderRepository::class),
            $app->make(ProductRepository::class),
        );
    });
}
```

### مرحله 3: Routes
```php
// routes/api.php
Route::post('/checkout', [CheckoutController::class, 'checkout'])
    ->middleware('auth:sanctum');
```

### مرحله 4: API Usage
```bash
POST /api/checkout
{
    "shipping_address": "تهران، خیابان فردوسی، شماره 123",
    "payment_method": "credit_card",
    "notes": "لطفاً صبح تحویل دهید"
}
```

## 🔑 کلیدی نکات

### 1. Atomicity (اتمیسیتی)
```php
DB::transaction(...) // یا همه / یا هیچ
```

### 2. Consistency (سازگاری)
```
Order + Stock Decrement = همیشه synchronized
```

### 3. Race Condition Prevention
```php
// Atomic check + update
WHERE stock >= quantity
UPDATE stock -= quantity
```

### 4. Rollback Support
```php
// اگر Error → تمام تغییرات برگردان
// Cart unchanged
// Stock unchanged
// Order not created
```

## 📊 جریان کامل

```
User AddToCart
     ↓
User Checkout
     ↓
CheckoutController
     ↓
CheckoutService::checkout()
     ↓
DB::transaction() [START]
     ├─ validateStock()
     ├─ createOrder()
     ├─ decrementProductStock()
     └─ clearCart()
     ↓
DB::transaction() [COMMIT/ROLLBACK]
     ↓
OrderPlaced Event
     ├─ SendEmail
     ├─ NotifyAdmin
     └─ CreateShippingLabel
     ↓
Response 200 (Success) or 422 (Error)
```

## 🧪 Testing

```bash
# تمام Tests
php artisan test tests/Feature/CheckoutTest.php

# یک Test مشخص
php artisan test tests/Feature/CheckoutTest.php --filter test_successful_checkout_creates_order_and_decrements_stock

# Coverage
php artisan test --coverage tests/Feature/CheckoutTest.php
```

## ✅ Checklist

- [ ] Migrations اجرا شدند
- [ ] CheckoutService و Controller ایجاد شدند
- [ ] Service Provider ثبت شد
- [ ] Routes اضافه شدند
- [ ] Tests نوشته و pass کردند
- [ ] Event Listeners اضافه شدند
- [ ] Documentation به تیم منتقل شد
- [ ] Environment setup انجام شد

## 🔐 Security Notes

✅ **Auth:** تمام endpoints authenticated باید باشند
✅ **Validation:** Input‌ها validate می‌شوند
✅ **Authorization:** سفارش‌های خود کاربر فقط
✅ **Race Condition:** WHERE clause محافظت می‌کند
✅ **Inventory:** موجودی منفی نمی‌شود

## 📈 Monitoring

```php
Log::info('Order created', [
    'order_id' => $order->id,
    'user_id' => $order->user_id,
    'total' => $order->total_amount,
]);

// Alert: Low Stock
if ($product->stock <= $product->low_stock_alert) {
    event(new ProductLowStock($product));
}
```

## 🎓 نتیجه

| قبل | بعد |
|-----|-----|
| ❌ Order بدون Stock Decrement | ✅ Order + Stock اتمی |
| ❌ Inconsistent Database | ✅ Always Consistent |
| ❌ Race Condition Risk | ✅ Atomic Protected |
| ❌ No Refund Support | ✅ Easy Cancellation |
| ❌ بدون Audit Trail | ✅ Complete History |

---

## 📞 سوالات؟

نگاه کنید به:
1. [SOLUTION_SUMMARY.md](SOLUTION_SUMMARY.md) - مختصر
2. [CHECKOUT_ARCHITECTURE.md](CHECKOUT_ARCHITECTURE.md) - جزئیات
3. [VISUAL_FLOWS.md](VISUAL_FLOWS.md) - دیاگرام
4. [IMPLEMENTATION_GUIDE.md](IMPLEMENTATION_GUIDE.md) - عملی

---

**Last Updated:** 2024  
**Status:** ✅ Ready to Deploy
