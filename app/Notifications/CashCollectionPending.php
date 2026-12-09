<?php

namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Notifications\Notification;

class CashCollectionPending extends Notification
{
    public function __construct(public Payment $payment)
    {
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $amount = number_format($this->payment->amount, 2);

        return [
            'title' => 'Cobro en efectivo pendiente',
            'message' => "Voucher {$this->payment->voucher_code} · Bs. {$amount}.",
            'url' => "/voucher/{$this->payment->id}",
            'payment_id' => $this->payment->id,
        ];
    }
}
