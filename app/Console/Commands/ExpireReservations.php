<?php

namespace App\Console\Commands;

use App\Services\ReservationService;
use Illuminate\Console\Command;

class ExpireReservations extends Command
{
    protected $signature = 'reservations:expire';

    protected $description = 'Libera horarios vencidos (sin revisión o sin pago) y marca reservas completadas.';

    public function handle(ReservationService $service): int
    {
        $this->info('Reservas actualizadas: ' . $service->runLifecycle());

        return self::SUCCESS;
    }
}
