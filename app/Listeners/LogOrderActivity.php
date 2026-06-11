<?php

namespace App\Listeners;

use App\Events\OrderPlaced;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class LogOrderActivity implements ShouldQueue
{
    public function handle(OrderPlaced $event): void
    {
        Log::channel('orders')->info('New order placed', [
            'order_id' => $event->order->id,
            'user_id' => $event->order->user_id,
            'total' => $event->order->total_amount,
        ]);
    }
}
