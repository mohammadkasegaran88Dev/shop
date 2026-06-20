// مثال: نحوه‌ی ثبت روت‌ها
// routes/api.php

Route::middleware(['auth:sanctum'])->group(function () {
    
    // سبد خریدی
    Route::prefix('cart')->group(function () {
        Route::get('/', [CartController::class, 'show']);
        Route::post('/items', [CartController::class, 'addItem']);
        Route::put('/items/{item}', [CartController::class, 'updateItem']);
        Route::delete('/items/{item}', [CartController::class, 'removeItem']);
        Route::delete('/', [CartController::class, 'clear']);
    });

    // تایید نهایی و سفارش
    Route::prefix('checkout')->group(function () {
        Route::post('/', [CheckoutController::class, 'checkout']);
        Route::delete('/{order}', [CheckoutController::class, 'cancel']);
    });

    // سفارش‌های کاربر
    Route::prefix('orders')->group(function () {
        Route::get('/', [OrderController::class, 'index']);
        Route::get('{order}', [OrderController::class, 'show']);
        Route::put('{order}/cancel', [OrderController::class, 'cancel']);
    });
});

/*
استفاده از API:

1. اضافه کردن محصول به سبد:
   POST /api/cart/items
   {
     "product_id": 1,
     "quantity": 2
   }

2. مشاهده سبد:
   GET /api/cart

3. تایید سفارش:
   POST /api/checkout
   {
     "shipping_address": "آدرس",
     "payment_method": "credit_card"
   }

4. لغو سفارش:
   DELETE /api/checkout/1
*/
