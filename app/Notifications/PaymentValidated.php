<?php

namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PaymentValidated extends Notification
{
    use Queueable;

    public function __construct(public Payment $payment)
    {
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'title' => 'Pago validado',
            'message' => "Tu pago ({$this->payment->voucher_code}) fue validado. Tu reserva quedó confirmada.",
            'url' => "/voucher/{$this->payment->id}",
            'payment_id' => $this->payment->id,
        ];
    }
}
