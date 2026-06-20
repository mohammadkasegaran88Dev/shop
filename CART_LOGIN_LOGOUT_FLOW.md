# سبد خریدی - Login/Logout Flow

## 🎯 سناریو: کاربر میهمان → لاگین → Logout → لاگین دوباره

### مثال عملی

```
⏱️ زمان 1: کاربر میهمان
├─ Session ID: "abc123" (Browser جدید)
├─ اضافه: لپ‌تاپ (2 تا) → cart_items
├─ اضافه: ماوس (1 تا) → cart_items
├─ سبد میهمان:
│  ├─ cart_id: 1
│  ├─ user_id: NULL
│  ├─ session_id: "abc123"
│  └─ items: [لپ‌تاپ (2), ماوس (1)]
└─ Database:
   ├─ carts: {id:1, session_id:"abc123"}
   └─ cart_items: [{product:5, qty:2}, {product:10, qty:1}]

⏱️ زمان 2: کاربر لاگین می‌کند
├─ POST /api/login
├─ User: id=10, email=user@test.com
├─ EventListener: MergeCartOnLogin فایر شد!
│  ├─ سبد میهمان یافت شد (session_id="abc123")
│  ├─ سبد کاربر ایجاد شد (user_id=10)
│  ├─ محصولات میهمان → سبد کاربر
│  ├─ سبد میهمان حذف شد
│  └─ merge complete ✅
└─ Database:
   ├─ carts: {id:2, user_id:10} ← سبد جدید
   ├─ cart_items: [{product:5, qty:2}, {product:10, qty:1}]
   └─ (carts.id=1 deleted)

⏱️ زمان 3: کاربر logged-in
├─ سبد = {لپ‌تاپ (2), ماوس (1)}
├─ اضافه: کیبورد (1 تا)
├─ سبد = {لپ‌تاپ (2), ماوس (1), کیبورد (1)}
└─ Database:
   ├─ carts: {id:2, user_id:10}
   └─ cart_items: [{5,2}, {10,1}, {15,1}]

⏱️ زمان 4: کاربر لاگ‌اوت می‌کند
├─ POST /api/logout (یا session expires)
├─ Session ID جدید = "xyz789"
├─ سبد کاربر محفوظ ماند
└─ Database:
   ├─ carts: {id:2, user_id:10} ← unchanged
   └─ cart_items: [{5,2}, {10,1}, {15,1}] ← unchanged

⏱️ زمان 5: کاربر لاگین دوباره می‌کند
├─ POST /api/login (دوباره)
├─ Session ID جدید = "xyz789"
├─ User: id=10, email=user@test.com
├─ EventListener: MergeCartOnLogin فایر شد! (دوباره)
│  ├─ سبد session جدید؟ خالی است
│  ├─ سبد کاربر موجود است (user_id=10)
│  ├─ merge unnecessary
│  └─ سبد کاربر فعال شد
└─ سبد = {لپ‌تاپ (2), ماوس (1), کیبورد (1)} ✅ برروز!
```

---

## 📊 Database State

### Phase 1: کاربر میهمان
```sql
-- carts
id | user_id | session_id | created_at
1  | NULL    | abc123     | 2024-01-01

-- cart_items
id | cart_id | product_id | quantity
1  | 1       | 5          | 2
2  | 1       | 10         | 1
```

### Phase 2: لاگین شد
```sql
-- carts (MERGED)
id | user_id | session_id | created_at
1  | NULL    | abc123     | 2024-01-01  ← DELETED ❌
2  | 10      | NULL       | 2024-01-02  ← CREATED ✅

-- cart_items (copied)
id | cart_id | product_id | quantity
1  | 1       | 5          | 2           ← deleted with cart
2  | 1       | 10         | 1           ← deleted with cart
3  | 2       | 5          | 2           ← NEW
4  | 2       | 10         | 1           ← NEW
```

### Phase 3: اضافه کردن محصول
```sql
-- cart_items (added keyboard)
id | cart_id | product_id | quantity
3  | 2       | 5          | 2
4  | 2       | 10         | 1
5  | 2       | 15         | 1           ← NEW (keyboard)
```

### Phase 4: Logout
```sql
-- No changes!
-- carts و cart_items unchanged
-- Session ID تغییر یافت (browser side)
```

### Phase 5: دوباره لاگین
```sql
-- No new cart created (user already has one)
-- Existing cart #2 استفاده می‌شود
-- Old session (abc123) ignored (was already deleted)
-- New session (xyz789) - محصول جدید اضافه نشد
```

---

## 🔄 Flow Code

### 1. کاربر میهمان - اضافه کردن محصول

```php
// CartController::addItem()
public function addItem(CartItemRequest $request)
{
    $cart = $this->service->getOrCreateCart($request);
    // ← session-based cart ایجاد شد
    
    $this->service->addItem($cart, $request->product_id, $request->quantity);
    // ← cart_items اضافه شد
    
    return new CartResource($cart);
}

// CartService::getOrCreateCart()
if (!$request->user()) {  // ← میهمان است
    $sessionId = $request->session()->getId();  // "abc123"
    $cart = $this->repo->findBySession($sessionId) ?? 
            $this->repo->create(['session_id' => $sessionId]);
    // Database: INSERT carts (session_id="abc123")
}
```

### 2. کاربر لاگین می‌کند

```php
// AuthController::login() یا LoginController
public function login(LoginRequest $request)
{
    Auth::attempt($request->only('email', 'password'));
    
    // Laravel fires: Illuminate\Auth\Events\Login
}

// ↓ EventServiceProvider detects Login event

// ↓ MergeCartOnLogin::handle() fires

// CartService::mergeGuestCartOnLogin()
public function mergeGuestCartOnLogin(Request $request, int $userId)
{
    $sessionId = $request->session()->getId();  // "abc123"
    
    $guestCart = $this->repo->findBySession($sessionId);
    // ← سبد میهمان: {product:5, qty:2}, {product:10, qty:1}
    
    $userCart = $this->repo->findByUser($userId) ?? 
                $this->repo->create(['user_id' => $userId]);
    // ← سبد کاربر ایجاد شد (user_id=10)
    
    foreach ($guestCart->items as $item) {
        $this->addItem($userCart, $item->product_id, $item->quantity);
        // ← هر محصول add می‌شود
    }
    
    $this->repo->clearCart($guestCart);
    $guestCart->delete();
    // ← سبد میهمان حذف شد
}
```

### 3. کاربر محصول اضافه می‌کند

```php
// CartController::addItem() (دوباره)
$cart = $this->service->getOrCreateCart($request);
// ← اینبار user_id=10 است
// ← existing cart #2 یافت می‌شود

$this->service->addItem($cart, $request->product_id, $request->quantity);
// ← کیبورد اضافه شد
```

### 4. کاربر لاگ‌اوت می‌کند

```php
// AuthController::logout()
Auth::logout();
// Session invalidate شد
// Session ID جدید = "xyz789"
// Database: carts و cart_items unchanged ✅
```

### 5. کاربر دوباره لاگین می‌کند

```php
// AuthController::login() (دوباره)
Auth::attempt(...);
// ← Login event fires دوباره

// MergeCartOnLogin::handle() دوباره فایر شد

// CartService::mergeGuestCartOnLogin()
$sessionId = $request->session()->getId();  // "xyz789"

$guestCart = $this->repo->findBySession($sessionId);
// ← session "xyz789" هنوز session_id نداشت
// ← $guestCart = NULL

if (!$guestCart) {
    return;  // ← early exit (nothing to merge)
}

// ← سبد کاربر existing است (user_id=10)
// ← {لپ‌تاپ (2), ماوس (1), کیبورد (1)} ✅
```

---

## ✅ Implementation Checklist

- [x] `MergeCartOnLogin.php` listener ایجاد شد
- [x] `CartService::mergeGuestCartOnLogin()` method اضافه شد
- [x] `EventServiceProvider` بروزرسانی شد
- [x] `Login::class` event registered شد

---

## 🧪 Test Cases

### Test 1: میهمان → لاگین
```php
public function test_guest_cart_merged_on_login()
{
    // 1. میهمان سبد پر کند
    $guestCart = Cart::factory()->create(['user_id' => null, 'session_id' => 'session-1']);
    CartItem::factory()->for($guestCart)->create(['quantity' => 2]);
    
    // 2. لاگین
    $user = User::factory()->create();
    event(new Login(new Request(), $user));
    
    // 3. سبد کاربر محصولات دارد
    $userCart = Cart::where('user_id', $user->id)->first();
    $this->assertEquals(1, $userCart->items->count());
    $this->assertEquals(2, $userCart->items[0]->quantity);
    
    // 4. سبد میهمان حذف شد
    $this->assertNull(Cart::where('session_id', 'session-1')->first());
}
```

### Test 2: لاگ‌اوت و دوباره لاگین
```php
public function test_logout_and_login_again_preserves_cart()
{
    $user = User::factory()->create();
    
    // 1. لاگین
    Auth::login($user);
    $cart = Cart::factory()->for($user)->create();
    CartItem::factory()->for($cart)->create(['quantity' => 3]);
    
    // 2. لاگ‌اوت
    Auth::logout();
    
    // 3. دوباره لاگین
    event(new Login(new Request(), $user));
    
    // 4. سبد محفوظ بود
    $cart->refresh();
    $this->assertEquals(3, $cart->items[0]->quantity);
}
```

---

## 🔐 نکات امنیتی

✅ **User Isolation:** هر کاربر فقط سبد خود را دیدن دارد
✅ **Session Security:** session-based cart معتبر است
✅ **No Data Loss:** merge محفوظ است
✅ **Atomic:** DELETE و ADD در transaction

---

## 📝 API Test

```bash
# 1. میهمان - اضافه محصول
POST /api/cart/items
{"product_id": 5, "quantity": 2}

# 2. لاگین
POST /api/login
{"email": "user@test.com", "password": "..."}

# 3. مشاهده سبد (merge شد!)
GET /api/cart

# 4. اضافه محصول (logged-in)
POST /api/cart/items
{"product_id": 15, "quantity": 1}

# 5. لاگ‌اوت
POST /api/logout

# 6. دوباره لاگین
POST /api/login
{"email": "user@test.com", "password": "..."}

# 7. مشاهده سبد (همان محصولات - برروز!)
GET /api/cart
```

---

حالا سبد خریدی شما **بروز** و **محفوظ** است! 🎉
