<?php

namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentReceivedNotification extends Notification
{
    use Queueable;

    public function __construct(public Payment $payment) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('تم استلام دفعة')
            ->line('تم استلام دفعة رقم '.$this->payment->payment_number)
            ->line('العميل: '.$this->payment->customer->name)
            ->line('المبلغ: '.number_format((float) $this->payment->amount, 2));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'payment_received',
            'payment_id' => $this->payment->id,
            'payment_number' => $this->payment->payment_number,
            'message' => 'تم استلام دفعة بمبلغ '.number_format((float) $this->payment->amount, 2),
        ];
    }
}
