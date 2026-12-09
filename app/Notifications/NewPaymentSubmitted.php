<?php

namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewPaymentSubmitted extends Notification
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
            'title' => 'Comprobante de pago recibido',
            'message' => "{$this->payment->reservation->user->name} subió un comprobante para el voucher {$this->payment->voucher_code}. Pendiente de validar.",
            'url' => '/pagos',
            'payment_id' => $this->payment->id,
        ];
    }
}
