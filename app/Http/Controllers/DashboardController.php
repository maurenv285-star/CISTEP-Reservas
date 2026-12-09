<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Resource;
use App\Models\User;
use App\Services\ReservationService;
use App\Support\Cistep;

class DashboardController extends Controller
{
    public function __construct(private ReservationService $service)
    {
        // Libera horarios vencidos antes de calcular los contadores del panel.
        $this->service->runLifecycleThrottled();
    }

    public function admin()
    {
        $requests = $this->service->requestRows(Reservation::get(['id', 'status', 'recurrence_group_id']));
        $data = [
            'totalReservas' => $requests->count(),
            'reservasPendientes' => $requests->where('status', Cistep::PENDIENTE)->count(),
            'totalRecursos' => Resource::count(),
            'totalUsuarios' => User::count(),
            'recursosSinTecnico' => Resource::doesntHave('technicians')->where('status', 'disponible')->get(),
        ];

        return view('dashboard-admin', $data);
    }

    public function tecnico()
    {
        $ids = auth()->user()->assignedResourceIds();
        $reservations = Reservation::involvingResources($ids)
            ->whereIn('status', ReservationService::REQUEST_STATUS_PRIORITY)
            ->orderBy('reservation_date')->orderBy('start_time')->get(['id', 'status', 'recurrence_group_id']);
        $requests = $this->service->requestRows($reservations)->groupBy('status');
        $pending = $requests->get(Cistep::PENDIENTE, collect());

        $data = [
            'totalRecursos' => count($ids),
            'pendientes' => $pending->count(),
            'confirmadas' => $requests->get(Cistep::CONFIRMADA, collect())->count(),
            'esperandoPago' => $requests->get(Cistep::APROBADA_PAGO, collect())->count(),
            'porRevisar' => Reservation::with(['user', 'resource', 'resources'])->whereKey($pending->take(5)->pluck('id')->all())
                ->orderBy('reservation_date')->orderBy('start_time')->get(),
        ];

        return view('dashboard-tecnico', $data);
    }

    public function gerente()
    {
        $data = [
            'totalReservas' => $this->service->requestRows(Reservation::get(['id', 'status', 'recurrence_group_id']))->count(),
            'pagosPorRevisar' => Payment::where('status', Cistep::EN_REVISION)->count(),
            'totalRecaudado' => Payment::where('status', Cistep::VALIDADO)->sum('amount'),
            'ocupacionPorRecurso' => Resource::withCount('bookings')
                ->orderByDesc('bookings_count')
                ->take(5)
                ->get(),
            'recursosDisponibles' => Resource::where('status', 'disponible')->count(),
            'recursosMantenimiento' => Resource::where('status', 'mantenimiento')->count(),
        ];

        return view('dashboard-gerente', $data);
    }

    public function externo()
    {
        $userId = auth()->id();

        $reservations = Reservation::where('user_id', $userId)
            ->orderByDesc('reservation_date')->orderByDesc('start_time')->get();
        $misReservas = $this->service->requestRows($reservations)->take(5)->load(['resource', 'resources']);

        $data = [
            'pagosPendientes' => Payment::forUser($userId)->awaitingPayment()->count(),
            'misReservas' => $misReservas,
        ];

        return view('dashboard-externo', $data);
    }
}
