<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewOrderNotification extends Notification
{
    use Queueable;

    public function __construct(public Order $order)
    {
    }

    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('سفارش جدید #' . $this->order->tracking_code)
            ->line('یک سفارش جدید ثبت شد.')
            ->line('مبلغ: ' . $this->order->total_amount)
            ->action('مشاهده سفارش', url('/admin/orders/' . $this->order->id));
    }
}
