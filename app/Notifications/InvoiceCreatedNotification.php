<?php

namespace App\Notifications;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvoiceCreatedNotification extends Notification
{
    use Queueable;

    public function __construct(public Invoice $invoice) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('فاتورة جديدة')
            ->line('تم إنشاء فاتورة جديدة رقم '.$this->invoice->invoice_number)
            ->line('العميل: '.$this->invoice->customer->name)
            ->line('المبلغ: '.number_format((float) $this->invoice->total, 2));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'invoice_created',
            'invoice_id' => $this->invoice->id,
            'invoice_number' => $this->invoice->invoice_number,
            'message' => 'تم إنشاء فاتورة جديدة رقم '.$this->invoice->invoice_number,
        ];
    }
}
