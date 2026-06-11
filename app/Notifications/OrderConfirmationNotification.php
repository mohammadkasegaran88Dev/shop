<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderConfirmationNotification extends Notification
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
            ->subject('تأیید سفارش #' . $this->order->tracking_code)
            ->greeting('سفارش شما ثبت شد')
            ->line('کد پیگیری: ' . $this->order->tracking_code)
            ->line('مبلغ کل: ' . number_format($this->order->total_amount) . ' تومان')
            ->action('مشاهده سفارش', config('app.frontend_url') . '/orders/' . $this->order->id)
            ->salutation('با تشکر');
    }
}
