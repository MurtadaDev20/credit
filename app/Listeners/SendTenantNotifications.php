<?php

namespace App\Listeners;

use App\Events\CreditLimitExceeded;
use App\Events\InvoiceCreated;
use App\Events\PaymentReceived;
use App\Models\User;
use App\Notifications\CreditLimitExceededNotification;
use App\Notifications\InvoiceCreatedNotification;
use App\Notifications\PaymentReceivedNotification;
use Illuminate\Support\Facades\Notification;

class SendTenantNotifications
{
    public function handleInvoiceCreated(InvoiceCreated $event): void
    {
        $users = $this->tenantUsers($event->invoice->tenant_id);
        Notification::send($users, new InvoiceCreatedNotification($event->invoice));
    }

    public function handlePaymentReceived(PaymentReceived $event): void
    {
        $users = $this->tenantUsers($event->payment->tenant_id);
        Notification::send($users, new PaymentReceivedNotification($event->payment));
    }

    public function handleCreditLimitExceeded(CreditLimitExceeded $event): void
    {
        $users = $this->tenantUsers($event->customer->tenant_id);
        Notification::send($users, new CreditLimitExceededNotification($event->customer));
    }

    protected function tenantUsers(int $tenantId)
    {
        return User::query()->where('tenant_id', $tenantId)->where('is_active', true)->get();
    }
}
