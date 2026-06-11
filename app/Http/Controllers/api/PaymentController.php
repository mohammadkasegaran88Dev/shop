<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\Order;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class PaymentController extends BaseApiController
{
    public function __construct(private PaymentService $paymentService)
    {
    }

    public function pay(Order $order)
    {
        $this->authorize('view', $order);

        $callbackUrl = route('payment.callback');
        $redirectUrl = $this->paymentService->initiate($order, $callbackUrl);

        return $this->success(['redirect_url' => $redirectUrl]);
    }

    public function callback(Request $request)
    {
        $authority = $request->query('Authority');
        $status = $request->query('Status');

        if ($status !== 'OK') {
            return $this->error('Payment cancelled by user.', 400);
        }

        $payment = $this->paymentService->verify($authority);

        return $payment->status === 'paid'
            ? $this->success(['ref_id' => $payment->transaction_id], 'Payment successful.')
            : $this->error('Payment verification failed.', 402);
    }
}
