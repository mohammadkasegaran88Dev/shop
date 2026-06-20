<?php

namespace App\Http\Controllers\Api;

use App\Events\OrderPlaced;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Http\Resources\OrderResource;
use App\Models\Cart;
use App\Services\CheckoutService;
use Illuminate\Http\JsonResponse;

class CheckoutController extends Controller
{
    public function __construct(private CheckoutService $service)
    {
    }

    /**
     * تایید نهایی و ایجاد سفارش
     */
    public function checkout(CheckoutRequest $request): OrderResource|JsonResponse
    {
        try {
            $cart = $this->getCart($request);

            $order = $this->service->checkout($cart, [
                'shipping_address' => $request->shipping_address,
                'payment_method' => $request->payment_method,
                'notes' => $request->notes ?? null,
            ]);

            // رویداد: سفارش ایجاد شد
            OrderPlaced::dispatch($order);

            return new OrderResource($order);

        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * لغو سفارش
     */
    public function cancel(CheckoutRequest $request): JsonResponse
    {
        try {
            $order = $this->service->cancelOrder($request->order_id);

            return response()->json([
                'message' => 'سفارش با موفقیت لغو شد',
                'order' => new OrderResource($order),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    private function getCart($request): Cart
    {
        return $request->user()->cart ?? throw new \Exception('سبد خریدی یافت نشد');
    }
}
