<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewReservationRequest extends Notification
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
        return [
            'title' => 'Nueva solicitud de reserva',
            'message' => "{$this->reservation->user->name} solicitó \"{$this->reservation->resourceNames()}\" para el " .
                \Carbon\Carbon::parse($this->reservation->reservation_date)->format('d/m/Y') . '.',
            'url' => '/reservas',
            'reservation_id' => $this->reservation->id,
        ];
    }
}
