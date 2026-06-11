<?php

// app/Services/PaymentService.php
namespace App\Services;

use App\Contracts\PaymentGateway;
use App\Models\Order;
use App\Models\Payment;
use App\Repositories\OrderRepository;

class PaymentService
{
    public function __construct(
        private PaymentGateway $gateway,
        private OrderRepository $orders
    ) {
    }

    public function initiate(Order $order, string $callbackUrl): string
    {
        $result = $this->gateway->request(
            $order->total_price,
            "Payment for order #{$order->id}",
            $callbackUrl
        );

        $order->payment()->create([
            'user_id' => $order->user_id,
            'gateway' => config('payment.default'),
            'status' => 'pending',
            'amount' => $order->total_price,
            'authority' => $result['authority'],
        ]);

        return $this->gateway->redirectUrl($result['authority']);
    }

    public function verify(string $authority): Payment
    {
        $payment = Payment::where('authority', $authority)->firstOrFail();

        $result = $this->gateway->verify($authority, $payment->amount);

        $payment->update([
            'status' => $result['success'] ? 'paid' : 'failed',
            'transaction_id' => $result['ref_id'] ?? null,
            'gateway_response' => $result,
        ]);

        if ($result['success']) {
            $this->orders->updateStatus($payment->order_id, 'processing');
        }

        return $payment;
    }
}
