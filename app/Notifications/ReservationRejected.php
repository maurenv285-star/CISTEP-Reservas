<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ReservationRejected extends Notification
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
        $motivo = $this->reservation->rejected_reason
            ? " Motivo: {$this->reservation->rejected_reason}"
            : '';

        return [
            'title' => 'Reserva rechazada',
            'message' => "Tu reserva de \"{$this->reservation->resourceNames()}\" fue rechazada.{$motivo}",
            'url' => '/reservas',
            'reservation_id' => $this->reservation->id,
        ];
    }
}
