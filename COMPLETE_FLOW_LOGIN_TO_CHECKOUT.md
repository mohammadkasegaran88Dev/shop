# ✅ جریان کامل: Login → Cart → Checkout

## 🎯 خلاصه ساختار

```
Authenticated User (فقط!)
    ↓
CartController
    ├─ addItem()
    ├─ removeItem()
    ├─ updateItem()
    └─ show()
    ↓
CartService (Business Logic)
    ├─ getOrCreateCart()
    ├─ addItem()
    └─ ...
    ↓
CartRepository (Database)
    ├─ findByUser()
    ├─ create()
    └─ ...
    ↓
CheckoutController
    └─ checkout()
    ↓
CheckoutService (Transaction)
    ├─ validateStock()
    ├─ createOrder()
    ├─ decrementProductStock()
    └─ clearCart()
    ↓
Database (Atomic)
    ├─ carts
    ├─ cart_items
    ├─ orders
    └─ order_items
```

---

## 🔄 جریان Step-by-Step

### مرحله 1: کاربر Login میکند

```bash
POST /api/login
{
    "email": "user@test.com",
    "password": "password123"
}

Response:
{
    "user": {...},
    "token": "eyJ0eXAi..."
}
```

**Backend:**
```php
// AuthController::login()
Auth::attempt($credentials);
// User.id = 10
```

---

### مرحله 2: کاربر محصول را اضافه میکند

```bash
POST /api/cart/items
Authorization: Bearer {token}
{
    "product_id": 5,
    "quantity": 2
}
```

**Backend Flow:**

```php
// ① CartController::addItem()
public function addItem(CartItemRequest $request)
{
    $cart = $this->service->getOrCreateCart($request->user());
    // ↓ user = User::find(10)
}

// ② CartService::getOrCreateCart()
public function getOrCreateCart(User $user): Cart
{
    return $this->repo->findByUser($user->id)
        ?? $this->repo->create(['user_id' => $user->id]);
}

// ③ CartRepository::findByUser()
public function findByUser(int $userId): ?Cart
{
    return Cart::with('items.product')
        ->where('user_id', $userId)
        ->first();
    // Database: SELECT * FROM carts WHERE user_id = 10
    // اگر موجود نیست: NULL
}

// ④ CartRepository::create()
public function create(array $data): Cart
{
    return Cart::create($data);
    // Database: INSERT INTO carts (user_id) VALUES (10)
    // Result: Cart {id: 1, user_id: 10}
}

// ⑤ CartService::addItem()
public function addItem(Cart $cart, int $productId, int $quantity): CartItem
{
    return $this->repo->addItem($cart->id, $productId, $quantity);
}

// ⑥ CartRepository::addItem()
public function addItem(int $cartId, int $productId, int $quantity): CartItem
{
    $item = $this->findItem($cartId, $productId);
    // SELECT * FROM cart_items WHERE cart_id = 1 AND product_id = 5
    // اگر موجود نیست: NULL
    
    if (!$item) {
        return CartItem::create([
            'cart_id' => 1,
            'product_id' => 5,
            'quantity' => 2,
        ]);
        // Database: INSERT INTO cart_items (...)
    }
}
```

**Response:**
```json
{
    "data": {
        "id": 1,
        "items": [
            {
                "id": 1,
                "product": {
                    "id": 5,
                    "name": "لپ‌تاپ",
                    "price": 2500000
                },
                "quantity": 2,
                "subtotal": 5000000
            }
        ],
        "total": 5000000
    }
}
```

**Database State:**
```sql
-- carts
id | user_id | created_at
1  | 10      | 2024-01-01

-- cart_items
id | cart_id | product_id | quantity
1  | 1       | 5          | 2
```

---

### مرحله 3: کاربر محصول دوم اضافه میکند

```bash
POST /api/cart/items
Authorization: Bearer {token}
{
    "product_id": 10,
    "quantity": 1
}
```

**Backend:**
- `getOrCreateCart()`: Cart #1 موجود است → بازگشت
- `findItem()`: product_id=10 در cart_id=1 نیست → NULL
- `CartItem::create()`: INSERT جدید

**Database State:**
```sql
-- cart_items
id | cart_id | product_id | quantity
1  | 1       | 5          | 2
2  | 1       | 10         | 1
```

---

### مرحله 4: مشاهده سبد

```bash
GET /api/cart
Authorization: Bearer {token}
```

**Backend:**
```php
// CartController::show()
public function show(Request $request)
{
    $cart = $this->service->getOrCreateCart($request->user());
    // Cart #1 (موجود)
    
    $cart->load('items.product');
    // SELECT * FROM cart_items WHERE cart_id = 1
    // SELECT * FROM products WHERE id IN (5, 10)
    
    return new CartResource($cart);
}
```

**Response:**
```json
{
    "data": {
        "id": 1,
        "items": [
            {
                "id": 1,
                "product": {...},
                "quantity": 2,
                "subtotal": 5000000
            },
            {
                "id": 2,
                "product": {...},
                "quantity": 1,
                "subtotal": 1000000
            }
        ],
        "total": 6000000
    }
}
```

---

### مرحله 5: تایید نهایی (Checkout)

```bash
POST /api/checkout
Authorization: Bearer {token}
{
    "shipping_address": "تهران، خیابان فردوسی شماره 123",
    "payment_method": "credit_card",
    "notes": "صبح تحویل دهید"
}
```

**Backend - Transaction Start:**

```php
// ① CheckoutController::checkout()
public function checkout(CheckoutRequest $request): OrderResource|JsonResponse
{
    $cart = $this->getCart($request);
    // Cart #1 (user_id = 10)
    
    $order = $this->service->checkout($cart, [...]);
}

// ② CheckoutService::checkout()
public function checkout(Cart $cart, array $checkoutData): Order
{
    return DB::transaction(function () use ($cart, $checkoutData) {
        // BEGIN TRANSACTION
        
        // ← Step A: Validate
        $cart->load('items.product');
        
        if ($cart->items->isEmpty()) {
            throw new Exception('سبد خالی است');
        }
        
        foreach ($cart->items as $item) {
            $this->validateStock($item->product, $item->quantity);
            // Product #5: stock 10 >= 2? ✅
            // Product #10: stock 20 >= 1? ✅
        }
        
        // ← Step B: Create Order
        $order = $this->createOrder($cart, $checkoutData);
        // Database: INSERT INTO orders
        // Database: INSERT INTO order_items (2 rows)
        
        // ← Step C: Decrement Stock
        foreach ($cart->items as $item) {
            $this->decrementProductStock($item->product, $item->quantity);
            // Product #5: UPDATE stock = 10 - 2 = 8
            // Product #10: UPDATE stock = 20 - 1 = 19
        }
        
        // ← Step D: Clear Cart
        $this->cartRepo->clearCart($cart);
        // Database: DELETE FROM cart_items WHERE cart_id = 1
        
        return $order;
        // ← COMMIT TRANSACTION
    });
}
```

**Detailed Steps:**

```php
// Step B.1: Create Order
$orderData = [
    'user_id' => 10,
    'status' => 'pending',
    'total_amount' => 0,
    'shipping_address' => '...',
    'payment_method' => 'credit_card',
    'notes' => 'صبح تحویل دهید',
];
Order::create($orderData);
// Database: INSERT INTO orders (...)
// Result: Order {id: 1, user_id: 10, ...}

// Step B.2: Create OrderItems
OrderItem::create([
    'order_id' => 1,
    'product_id' => 5,
    'quantity' => 2,
    'price' => 2500000,
    'subtotal' => 5000000,
]);
// Database: INSERT INTO order_items (...)

OrderItem::create([
    'order_id' => 1,
    'product_id' => 10,
    'quantity' => 1,
    'price' => 1000000,
    'subtotal' => 1000000,
]);

// Step B.3: Update Order total
Order::update(['total_amount' => 6000000]);
```

---

### مرحله 6: پس از Checkout

**Event Dispatch:**
```php
OrderPlaced::dispatch($order);
// Listeners:
// - SendOrderConfirmationEmail
// - NotifyAdminOfNewOrder
// - LogOrderActivity
```

**Response:**
```json
{
    "data": {
        "id": 1,
        "user_id": 10,
        "status": "pending",
        "total_amount": 6000000,
        "shipping_address": "تهران، خیابان فردوسی شماره 123",
        "payment_method": "credit_card",
        "notes": "صبح تحویل دهید",
        "items": [
            {
                "product_id": 5,
                "quantity": 2,
                "price": 2500000,
                "subtotal": 5000000
            },
            {
                "product_id": 10,
                "quantity": 1,
                "price": 1000000,
                "subtotal": 1000000
            }
        ]
    }
}
```

**Database Final State:**
```sql
-- carts (سبد پاک شد)
id | user_id | created_at
1  | 10      | 2024-01-01

-- cart_items (خالی!)
(empty)

-- orders
id | user_id | status  | total_amount | ...
1  | 10      | pending | 6000000      | ...

-- order_items
id | order_id | product_id | quantity | price    | subtotal
1  | 1        | 5          | 2        | 2500000  | 5000000
2  | 1        | 10         | 1        | 1000000  | 1000000

-- products
id | name      | stock (UPDATED!)
5  | لپ‌تاپ     | 8         (10 - 2)
10 | ماوس      | 19        (20 - 1)
```

---

## ⚡ Transaction Benefits

### موفق ✅
```
BEGIN
├─ Validate ✅
├─ Create Order ✅
├─ Create OrderItems ✅
├─ Decrement Stock ✅
├─ Clear Cart ✅
COMMIT
```

### ناموفق (مثلاً موجودی ناکافی) ❌
```
BEGIN
├─ Validate ❌ (stock < quantity)
ROLLBACK
└─ All changes undone
   ├─ Order NOT created
   ├─ OrderItems NOT created
   ├─ Stock unchanged
   └─ Cart unchanged
```

---

## 🔐 امنیت

✅ **Authentication:** فقط authenticated users
✅ **Authorization:** هر کاربر فقط سبد خود را دید
✅ **Data Integrity:** Transaction اطمینان دهنده
✅ **Race Condition:** WHERE clause محافظ می‌کند
✅ **Validation:** تمام inputs checked

---

## 📊 Database Schema

```
users
├─ id
├─ email
└─ ...

carts
├─ id (PK)
├─ user_id (FK) ← فقط authenticated users
└─ created_at

cart_items
├─ id (PK)
├─ cart_id (FK)
├─ product_id (FK)
└─ quantity

products
├─ id
├─ name
├─ price
├─ stock
├─ track_quantity
└─ ...

orders
├─ id (PK)
├─ user_id (FK)
├─ status
├─ total_amount
├─ shipping_address
├─ payment_method
└─ notes

order_items
├─ id (PK)
├─ order_id (FK)
├─ product_id (FK)
├─ quantity
├─ price (snapshot)
└─ subtotal
```

---

## ✅ Checklist کامل

- [x] **Authentication:** فقط logged-in users
- [x] **Cart Management:** user-based only
- [x] **Product Addition:** multiple items support
- [x] **Stock Validation:** quantity check
- [x] **Transaction:** all-or-nothing
- [x] **Race Condition:** atomic update
- [x] **Order Creation:** complete audit trail
- [x] **Price Snapshot:** historical data
- [x] **Cart Cleanup:** automatic
- [x] **Event Dispatch:** notifications
- [x] **Error Handling:** meaningful messages

---

## 🚀 جریان کامل (Visual)

```
┌─────────────────────────────────┐
│  User Login                     │
│  POST /api/login                │
│  email, password                │
└────────────┬────────────────────┘
             │
             ▼
┌─────────────────────────────────┐
│  Authenticated (Token)          │
│  Authorization: Bearer {token}  │
└────────────┬────────────────────┘
             │
    ┌────────┴────────┐
    │                 │
    ▼                 ▼
┌───────────┐   ┌───────────┐
│ Add Items │   │ View Cart │
│ POST ...  │   │ GET ...   │
└─────┬─────┘   └─────┬─────┘
      │               │
      └────────┬──────┘
               │
               ▼
    ┌──────────────────────┐
    │   Ready to Checkout  │
    │  POST /api/checkout  │
    └─────────┬────────────┘
              │
              ▼
    ┌──────────────────────────────┐
    │  DB::transaction() [START]   │
    ├──────────────────────────────┤
    │ ✅ Validate Stock           │
    │ ✅ Create Order             │
    │ ✅ Create OrderItems        │
    │ ✅ Decrement Stock          │
    │ ✅ Clear Cart               │
    │ ✅ COMMIT                   │
    └─────────┬────────────────────┘
              │
              ▼
    ┌──────────────────────┐
    │  OrderPlaced Event   │
    │  - Send Email        │
    │  - Notify Admin      │
    │  - Log Activity      │
    └─────────┬────────────┘
              │
              ▼
    ┌──────────────────────┐
    │  Response 200        │
    │  Order Details       │
    └──────────────────────┘
```

---

## 🎓 نتیجه

```
✅ سبد خریدی = User-based
✅ محصولات = محفوظ
✅ سفارش = Atomic
✅ Checkout = Transaction
✅ Stock = دقیق
✅ امنیت = کامل

همه چیز OK! 🎉
```

