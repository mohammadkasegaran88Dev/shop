<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CartItemRequest;
use App\Http\Resources\CartResource;
use App\Models\CartItem;
use App\Services\CartService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private CartService $service)
    {
    }

    /**
     * مشاهده سبد خریدی
     */
    public function show(Request $request)
    {
        $cart = $this->service->getOrCreateCart($request->user());
        $cart->load('items.product');
        return new CartResource($cart);
    }

    /**
     * اضافه کردن محصول به سبد
     */
    public function addItem(CartItemRequest $request)
    {
        $cart = $this->service->getOrCreateCart($request->user());
        $this->service->addItem($cart, $request->product_id, $request->quantity);
        $cart->load('items.product');
        return new CartResource($cart);
    }

    /**
     * تغییر تعداد محصول
     */
    public function updateItem(CartItemRequest $request, CartItem $item)
    {
        $this->service->updateItem($item, $request->quantity);
        $item->cart->load('items.product');
        return new CartResource($item->cart);
    }

    /**
     * حذف محصول از سبد
     */
    public function removeItem(Request $request, CartItem $item)
    {
        $cart = $item->cart;
        $this->service->removeItem($item);
        $cart->load('items.product');
        return new CartResource($cart);
    }

    /**
     * پاک کردن کل سبد
     */
    public function clear(Request $request)
    {
        $cart = $this->service->getOrCreateCart($request->user());
        $this->service->clearCart($cart);
        $cart->load('items.product');
        return new CartResource($cart);


        // $this->service->clearCart($cart);
        // $cart->load('items.product');
        // return new CartResource($cart);
    }
}
