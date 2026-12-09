<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ReservationApproved extends Notification
{
    use Queueable;

    public function __construct(public Reservation $reservation)
    {
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $pending = $this->reservation->status === 'aprobada_pago_pendiente';

        return [
            'title' => $pending ? 'Reserva aprobada: falta el pago' : 'Reserva confirmada',
            'message' => "Tu reserva de \"{$this->reservation->resourceNames()}\" para el " .
                \Carbon\Carbon::parse($this->reservation->reservation_date)->format('d/m/Y') .
                ($pending
                    ? ' fue aprobada. Elige el método de pago desde el detalle de la reserva. El plazo vence el ' . $this->reservation->payment_deadline?->format('d/m/Y H:i') . '.'
                    : ' fue aprobada y está confirmada.'),
            'url' => '/reservas',
            'reservation_id' => $this->reservation->id,
        ];
    }
}
