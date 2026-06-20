# معماری Checkout و مدیریت موجودی

## مشکل‌ای که حل می‌شود
وقتی کاربر سفارش را تایید می‌کند، باید:
1. ✅ موجودی محصولات کم شود
2. ✅ سفارش ثبت شود  
3. ✅ **همه اینها در یک Transaction اتفاق بیافتند** (یا کل موفق / کل ناموفق)

بدون Transaction اگر خرید ثبت شود اما موجودی کم نشود (یا برعکس)، سیستم ناسازگار می‌شود.

## معماری

### 1. **Flow کلی**

```
کاربر 
  ↓
CartController (اضافه کردن محصولات به سبد)
  ↓
CheckoutController (تایید نهایی)
  ↓
CheckoutService (Transaction شامل تمام عملیات)
  ├─ تعقق موجودی
  ├─ ایجاد Order
  ├─ ایجاد OrderItems  
  ├─ کاهش موجودی محصولات
  └─ پاک‌سازی سبد
```

### 2. **CheckoutService - Transaction**

```php
public function checkout(Cart $cart, array $checkoutData): Order
{
    return DB::transaction(function () use ($cart, $checkoutData) {
        // 1. تعقق موجودی
        $this->validateStock(...);
        
        // 2. ایجاد سفارش و آیتم‌های آن
        $order = $this->createOrder(...);
        
        // 3. کاهش موجودی
        $this->decrementProductStock(...);
        
        // 4. پاک‌کردن سبد
        $this->cartRepo->clearCart(...);
        
        return $order;
    });
}
```

**اگر هر مرحله‌ای Exception پرتاب کند:**
- تمام تغییرات Rollback می‌شوند
- Database سازگار می‌ماند

### 3. **Race Condition Prevention**

معضل: اگر دو کاربر همزمان آخرین محصول را سفارش دهند؟

**حل:**
```php
// استفاده از WHERE برای Atomic Update
Product::where('id', $product->id)
    ->where('stock', '>=', $quantity)  // چک موجودی در UPDATE
    ->decrement('stock', $quantity);
```

این اطمینان می‌دهد که فقط یکی موفق شود.

### 4. **لغو سفارش و برگردان موجودی**

```php
public function cancelOrder(Order $order): void
{
    DB::transaction(function () use ($order) {
        // برگردان موجودی برای هر آیتم
        foreach ($order->items as $item) {
            $item->product->increment('stock', $item->quantity);
        }
        
        // تغییر وضعیت
        $order->update(['status' => 'cancelled']);
    });
}
```

## استفاده

### Checkout API
```http
POST /api/checkout
Content-Type: application/json

{
    "shipping_address": "تهران، خیابان فردوسی، شماره 123",
    "payment_method": "credit_card",
    "notes": "لطفاً صبح تحویل دهید"
}

Response 200:
{
    "data": {
        "id": 1,
        "total_amount": 500000,
        "status": "pending",
        "items": [
            {
                "product_id": 5,
                "quantity": 2,
                "price": 250000,
                "subtotal": 500000
            }
        ]
    }
}
```

### خطاهای ممکن
```json
{
    "message": "محصول 'لپ‌تاپ' تنها 2 عدد موجود است"
}
```

## فوایدی‌ها

✅ **Data Integrity** - هیچ درخواست یتیم نمی‌ماند  
✅ **Atomicity** - یا همه موفق / یا همه ناموفق  
✅ **Race Condition Free** - بدون مسائل همزمانی  
✅ **Audit Trail** - تمام سفارش‌ها ثبت می‌شوند  
✅ **Refund Support** - برگشت موجودی ممکن است  

## Database Fields

### products table
```
- track_quantity (boolean) - آیا موجودی ردیابی شود؟
- stock (integer) - موجودی موجود
- low_stock_alert (integer) - آستانه هشدار (مثلاً 10)
```

### orders table
```
- session_id (string) - برای سبدهای میهمان
- shipping_address (text) - آدرس تحویل
- payment_method (enum) - روش پرداخت
- notes (text) - یادداشت‌های مشتری
```

### order_items table
```
- price (decimal) - قیمت در زمان خریدار
- subtotal (decimal) - قیمت × تعداد
```

## مثال کامل

```php
// در CartController یا صفحه‌ای دیگر
public function checkout(CheckoutRequest $request)
{
    $cart = Cart::where('session_id', $request->session()->getId())
                ->with('items.product')
                ->firstOrFail();

    try {
        $order = app(CheckoutService::class)->checkout($cart, [
            'shipping_address' => $request->shipping_address,
            'payment_method' => $request->payment_method,
        ]);

        // پس از موفقیت
        OrderPlaced::dispatch($order); // ارسال ایمیل، SMS و ...

        return new OrderResource($order);

    } catch (Exception $e) {
        return response()->json([
            'message' => $e->getMessage(),
        ], 422);
    }
}
```
