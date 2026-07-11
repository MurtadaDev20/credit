<?php

namespace App\Notifications;

use App\Models\Customer;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CreditLimitExceededNotification extends Notification
{
    use Queueable;

    public function __construct(public Customer $customer) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('تجاوز حد الائتمان')
            ->line('العميل '.$this->customer->name.' تجاوز حد الائتمان')
            ->line('الرصيد: '.number_format((float) $this->customer->balance, 2))
            ->line('الحد: '.number_format((float) $this->customer->credit_limit, 2));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'credit_limit_exceeded',
            'customer_id' => $this->customer->id,
            'message' => 'تجاوز العميل '.$this->customer->name.' حد الائتمان',
        ];
    }
}
