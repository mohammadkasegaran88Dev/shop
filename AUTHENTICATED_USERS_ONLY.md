# سبد خریدی - نسخه ساده‌شده (فقط Authenticated Users)

## ✅ تغییرات انجام شده

### 🗑️ حذف شده:
- ❌ `session_id` logic - Cart Model, Migrations, Repositories
- ❌ `MergeCartOnLogin` Listener
- ❌ Guest cart support

### ✅ ساده‌شده به:

```
Authenticated User ONLY
    ↓
CartService::getOrCreateCart(User $user)
    ↓
CartRepository::findByUser($userId)
    ├─ اگر موجود: بازگردان
    └─ اگر نه: ایجاد کن
    ↓
Cart::create(['user_id' => $userId])
```

---

## 📁 فایل‌های بروزرسانی‌شده

✅ **CartService.php**
- حذف: Request parameter
- اضافه: User parameter
- حذف: session-based logic

✅ **CartRepository.php**
- حذف: `findBySession()` method
- حذف: `mergeGuestCart()` method

✅ **CartController.php**
- تمام methods: `$request->user()` استفاده می‌کنند
- فقط authenticated routes

✅ **Cart Model**
- حذف: `session_id` از fillable
- فقط: `user_id`

✅ **Order Model**
- حذف: `session_id` از fillable

✅ **CheckoutService.php**
- حذف: `session_id` از Order creation

✅ **CheckoutController.php**
- ساده: فقط user-based logic

✅ **Migrations**
- `2024_01_03`: حذف session_id migration

✅ **EventServiceProvider.php**
- حذف: MergeCartOnLogin listener

---

## 🔄 جریان کار (ساده‌شده)

```
User Login
    ↓
POST /api/cart/items
{product_id: 5, quantity: 2}
    ↓
CartController::addItem()
    ├─ $cart = getOrCreateCart($request->user())
    ├─ addItem($cart, 5, 2)
    └─ return CartResource

GET /api/cart
    ↓
CartController::show()
    ├─ $cart = getOrCreateCart($request->user())
    └─ return CartResource

POST /api/checkout
{shipping_address, payment_method}
    ↓
CheckoutController::checkout()
    ├─ $cart = $request->user()->cart
    ├─ CheckoutService::checkout()
    │  ├─ validateStock()
    │  ├─ createOrder(user_id)
    │  ├─ decrementStock()
    │  └─ clearCart()
    └─ return OrderResource
```

---

## 🚀 Routes (authenticated only)

```php
Route::middleware(['auth:sanctum'])->prefix('cart')->group(function () {
    Route::get('/', [CartController::class, 'show']);
    Route::post('/items', [CartController::class, 'addItem']);
    Route::put('/items/{item}', [CartController::class, 'updateItem']);
    Route::delete('/items/{item}', [CartController::class, 'removeItem']);
    Route::delete('/', [CartController::class, 'clear']);
});

Route::middleware(['auth:sanctum'])->prefix('checkout')->group(function () {
    Route::post('/', [CheckoutController::class, 'checkout']);
    Route::delete('{order}', [CheckoutController::class, 'cancel']);
});
```

---

## 📝 API Examples

### 1. اضافه کردن محصول
```bash
POST /api/cart/items
Authorization: Bearer {token}
Content-Type: application/json

{
    "product_id": 5,
    "quantity": 2
}

Response 200:
{
    "data": {
        "id": 1,
        "items": [
            {
                "id": 1,
                "product": {...},
                "quantity": 2,
                "subtotal": 500000
            }
        ],
        "total": 500000
    }
}
```

### 2. مشاهده سبد
```bash
GET /api/cart
Authorization: Bearer {token}

Response 200:
{
    "data": {
        "id": 1,
        "items": [...],
        "total": 500000
    }
}
```

### 3. تایید سفارش
```bash
POST /api/checkout
Authorization: Bearer {token}
Content-Type: application/json

{
    "shipping_address": "تهران، خیابان فردوسی شماره 123",
    "payment_method": "credit_card",
    "notes": "لطفاً صبح تحویل دهید"
}

Response 200:
{
    "data": {
        "id": 1,
        "user_id": 10,
        "status": "pending",
        "total_amount": 500000,
        "items": [...]
    }
}
```

---

## ✅ Checklist نهایی

- [x] تمام session-based logic حذف شد
- [x] فقط user-based logic نگه‌داری شد
- [x] تمام controllers بروزرسانی شدند
- [x] تمام repositories بروزرسانی شدند
- [x] migrations به‌روزرسانی شدند
- [x] EventServiceProvider تمیز شد
- [x] MergeCartOnLogin حذف شد

---

## 🎯 نتیجه نهایی

```
BEFORE (پیچیده):
├─ Authenticated Cart (user_id)
├─ Guest Cart (session_id)
└─ Merge Logic

AFTER (ساده):
└─ Authenticated Cart Only
   └─ User-based
   └─ No sessions
   └─ No merge needed
```

**فقط authenticated users → فقط user-based carts → کوچک و ساده! 🎉**
