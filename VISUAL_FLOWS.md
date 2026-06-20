# Visual Flow Diagrams

## Flow 1: موفق Checkout

```
┌─────────────────────────────────────────────────────────────┐
│                    User Clicks Checkout                      │
└────────────────────────┬────────────────────────────────────┘
                         │
                         ▼
        ┌────────────────────────────────┐
        │  CheckoutController::checkout()│
        │  - Validate Request            │
        └────────────┬───────────────────┘
                     │
                     ▼
    ┌─────────────────────────────────────────┐
    │ DB::transaction (START)                 │
    └─────────────┬──────────────────────────┘
                  │
        ┌─────────▼──────────┐
        │ 1. validateStock() │
        │ ✅ Enough for all  │
        └─────────┬──────────┘
                  │
        ┌─────────▼───────────┐
        │ 2. createOrder()    │
        │ - Create Order #123 │
        │ - Create OrderItems │
        └─────────┬───────────┘
                  │
    ┌─────────────▼──────────────┐
    │ 3. decrementProductStock() │
    │ - WHERE stock >= qty       │
    │ - UPDATE stock -= qty      │
    │ ✅ 5 → 2                   │
    └─────────┬──────────────────┘
              │
    ┌─────────▼────────────┐
    │ 4. clearCart()       │
    │ - DELETE cart_items  │
    └─────────┬────────────┘
              │
    ┌─────────▼───────────────────┐
    │ DB::transaction (COMMIT) ✅  │
    └─────────┬───────────────────┘
              │
              ▼
    ┌──────────────────────────┐
    │ OrderPlaced::dispatch()  │
    │ - Send email             │
    │ - Notify admin           │
    └──────────┬───────────────┘
               │
               ▼
    ┌────────────────────────┐
    │ Response 200           │
    │ Order Resource         │
    └────────────────────────┘
```

## Flow 2: خطا در Checkout

```
┌─────────────────────────────────────────────────────────────┐
│           User Clicks Checkout                              │
│           (but stock NOT enough)                            │
└────────────────────────┬────────────────────────────────────┘
                         │
                         ▼
        ┌────────────────────────────────┐
        │  CheckoutController::checkout()│
        └────────────┬───────────────────┘
                     │
                     ▼
    ┌─────────────────────────────────────────┐
    │ DB::transaction (START)                 │
    └─────────────┬──────────────────────────┘
                  │
        ┌─────────▼──────────┐
        │ 1. validateStock() │
        │ ❌ NOT Enough!     │
        │ throw Exception    │
        └─────────┬──────────┘
                  │
    ┌─────────────▼──────────────┐
    │ DB::transaction (ROLLBACK) │
    │                             │
    │ - Order #123 (deleted)      │
    │ - OrderItems (deleted)      │
    │ - stock: 2 (unchanged)      │
    │ - cart_items: (unchanged)   │
    └─────────┬──────────────────┘
              │
              ▼
    ┌──────────────────────┐
    │ Catch Exception      │
    │ ❌ "Not enough stock"│
    └──────────┬───────────┘
               │
               ▼
    ┌────────────────────────┐
    │ Response 422           │
    │ Error Message          │
    │ User cart: INTACT      │
    └────────────────────────┘
```

## Flow 3: Race Condition Prevention

```
Scenario: 3 items left, 2 users both want to buy 3

Timeline (Concurrent):

User A                          User B
  │                               │
  ├─ SELECT stock (3)             │
  │  stock >= 3? ✅               ├─ SELECT stock (3)
  │  BUT WAIT!                     │  stock >= 3? ✅
  │                                │
  ├─ UPDATE stock -= 3             │
  │  3 → 0 ✅                      ├─ UPDATE WHERE stock >= 3
  │  Commit                        │  BUT stock = 0 now
  │  ✅ Success                    │  WHERE condition FAILS!
  │                                │
  │                                ├─ No rows updated
  │                                ├─ Exception thrown
  │                                ├─ Transaction ROLLBACK
  │                                ├─ Cart INTACT
  │                                └─ ❌ Failed - Try again

Key: WHERE clause is checked DURING update, not before
     → Atomic protection
```

## Flow 4: Database State Transitions

```
Before Checkout:
┌──────────────────┐  ┌──────────────────┐  ┌──────────────────┐
│ products         │  │ carts            │  │ cart_items       │
├──────────────────┤  ├──────────────────┤  ├──────────────────┤
│ id: 5            │  │ id: 1            │  │ id: 1            │
│ stock: 5 ← ●●●●● │  │ user_id: 10      │  │ cart_id: 1       │
└──────────────────┘  └──────────────────┘  │ product_id: 5    │
                                            │ quantity: 3      │
                                            └──────────────────┘

After Successful Checkout (Transaction Committed):
┌──────────────────┐  ┌──────────────────┐  ┌──────────────────┐
│ products         │  │ carts            │  │ cart_items       │
├──────────────────┤  ├──────────────────┤  ├──────────────────┤
│ id: 5            │  │ id: 1            │  │ (empty)          │
│ stock: 2 ← ●●    │  │ user_id: 10      │  │                  │
└──────────────────┘  └──────────────────┘  └──────────────────┘
                                            
┌──────────────────┐  ┌──────────────────┐
│ orders           │  │ order_items      │
├──────────────────┤  ├──────────────────┤
│ id: 123          │  │ id: 1            │
│ user_id: 10      │  │ order_id: 123    │
│ total: 6M        │  │ product_id: 5    │
│ status: pending  │  │ quantity: 3      │
└──────────────────┘  │ price: 2M        │
                      └──────────────────┘

Checkout Failed (Transaction Rolled Back):
┌──────────────────┐  ┌──────────────────┐  ┌──────────────────┐
│ products         │  │ carts            │  │ cart_items       │
├──────────────────┤  ├──────────────────┤  ├──────────────────┤
│ id: 5            │  │ id: 1            │  │ id: 1            │
│ stock: 5 ← ●●●●● │  │ user_id: 10      │  │ cart_id: 1       │
│ (unchanged)      │  └──────────────────┘  │ product_id: 5    │
└──────────────────┘                        │ quantity: 3      │
                    NO orders/order_items   │ (unchanged)      │
                    created or rolled back  └──────────────────┘
```

## API Endpoints Flow

```
CLIENT SIDE                         SERVER SIDE

Add to Cart:
POST /cart/items
{product_id, quantity}
        ├────────────────→ CartController::addItem()
        │                 └─ CartService::addItem()
        │                 └─ cart_items table INSERT
        ←────────────────┤ Response: CartResource

Show Cart:
GET /cart
        ├────────────────→ CartController::show()
        │                 └─ load items.product
        ←────────────────┤ Response: CartResource with items

Checkout:
POST /checkout
{shipping_address, payment_method}
        ├────────────────→ CheckoutController::checkout()
        │                 └─ CheckoutService::checkout()
        │                 └─ DB::transaction(
        │                 │   validateStock(),
        │                 │   createOrder(),
        │                 │   decrementStock(),
        │                 │   clearCart()
        │                 │ )
        │                 └─ OrderPlaced::dispatch()
        ←────────────────┤ Response 200: OrderResource
        
        On Error:
        ←────────────────┤ Response 422: Error Message
```

## Atomicity Guarantee

```
Transaction = All or Nothing

Without Transaction (❌ WRONG):
┌──────────────┐
│ Create Order │ ← Success
└──────────────┘
        │
        ├─ Crash / Error
        │
┌──────────────────┐
│ Decrement Stock  │ ← Never happens
└──────────────────┘
Result: Order exists, Stock not decreased ❌

With Transaction (✅ CORRECT):
┌──────────────────────────────────────────┐
│ BEGIN TRANSACTION                        │
│                                          │
│ 1. Create Order ✅                       │
│ 2. Decrement Stock ✅                    │
│ 3. Clear Cart ✅                         │
│                                          │
│ COMMIT (all succeed) OR ROLLBACK (error) │
└──────────────────────────────────────────┘
Result: All or nothing ✅
```
