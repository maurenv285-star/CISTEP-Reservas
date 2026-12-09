<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\Resource;
use App\Models\User;
use App\Notifications\NewReservationRequest;
use App\Notifications\SystemNotice;
use App\Services\ReservationService;
use App\Support\Cistep;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReservationController extends Controller
{
    private const MAX_DATES = 60;
    private const MAX_RESOURCES = 10;

    public function __construct(private ReservationService $service)
    {
    }

    /** Reservas que la persona puede ver según su rol (matriz de permisos). */
    private function visibleReservations(User $user)
    {
        $query = Reservation::with(['user', 'resource', 'resources.images', 'payment.receivedBy', 'payment.validatedBy']);

        if ($user->role === 'externo') {
            $query->where('user_id', $user->id);
        } elseif ($user->role === 'tecnico') {
            // Una solicitud con varios recursos le llega a quien atienda al menos uno de ellos.
            $query->involvingResources($user->assignedResourceIds());
        }

        return $query;
    }

    public function index(Request $request)
    {
        $this->service->runLifecycleThrottled();

        $user = auth()->user();

        $resources = Resource::with('images')->where('status', 'disponible')->orderBy('name')->get();

        $reservations = $this->visibleReservations($user)
            ->orderBy('reservation_date', 'desc')
            ->orderBy('start_time', 'desc')
            ->get();

        $recurrenceGroups = $reservations->whereNotNull('recurrence_group_id')->groupBy('recurrence_group_id')
            ->map(fn ($group) => $group->sortBy('reservation_date')->values());

        $requestRows = $this->service->requestRows($reservations);
        $statusFilter = null;
        $status = $request->query('estado');
        if (in_array($status, ReservationService::REQUEST_STATUS_PRIORITY, true)) {
            $statusFilter = $status;
            $requestRows = $requestRows->where('status', $statusFilter)->values();
            $reservations = $requestRows->flatMap(fn (Reservation $reservation) =>
                $recurrenceGroups->get($reservation->recurrence_group_id, collect([$reservation])));
        }

        return view('reservas', compact('resources', 'reservations', 'requestRows', 'recurrenceGroups', 'statusFilter'));
    }

    /** Acepta resource_ids[] (varios) o resource_id (compatibilidad con el formulario anterior). */
    private function normalizeResourceInput(Request $request): void
    {
        if (! $request->has('resource_ids') && $request->filled('resource_id')) {
            $request->merge(['resource_ids' => [$request->input('resource_id')]]);
        }
    }

    /** Recursos pedidos, en el orden en que el usuario los eligió. */
    private function resourcesFromIds(array $ids)
    {
        $found = Resource::with('images')->whereIn('id', $ids)->get()->keyBy('id');

        return collect($ids)->map(fn ($id) => $found[(int) $id])->values();
    }

    public function store(Request $request)
    {
        $this->normalizeResourceInput($request);

        $data = $request->validate([
            'resource_ids' => 'required|array|min:1|max:' . self::MAX_RESOURCES,
            'resource_ids.*' => 'distinct|exists:resources,id',
            'reservation_type' => 'required|in:unica,recurrente',
            'reservation_date' => 'nullable|date|required_if:reservation_type,unica|after_or_equal:today',
            // Una solicitud recurrente trae la lista de fechas ya revisada por el usuario (dates[])
            // o, como alternativa, un rango con días de la semana.
            'dates' => 'nullable|array|max:' . self::MAX_DATES,
            'dates.*' => 'date_format:Y-m-d|after_or_equal:today|before_or_equal:' . now()->addYear()->toDateString(),
            'start_date' => ['nullable', 'date', 'after_or_equal:today', Rule::requiredIf(fn () => $request->input('reservation_type') === 'recurrente' && ! $request->filled('dates'))],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date', Rule::requiredIf(fn () => $request->input('reservation_type') === 'recurrente' && ! $request->filled('dates'))],
            'days' => ['nullable', 'array', Rule::requiredIf(fn () => $request->input('reservation_type') === 'recurrente' && ! $request->filled('dates'))],
            'days.*' => 'integer|between:0,6',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'activity' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
        ], [
            'resource_ids.required' => 'Elige al menos un recurso.',
            'resource_ids.max' => 'Una solicitud admite como máximo ' . self::MAX_RESOURCES . ' recursos.',
            'end_time.after' => 'La hora de fin debe ser posterior a la hora de inicio.',
            'reservation_date.after_or_equal' => 'No se puede reservar en una fecha pasada.',
            'start_date.after_or_equal' => 'No se puede reservar en una fecha pasada.',
        ]);

        $resources = $this->resourcesFromIds($data['resource_ids']);

        $unavailable = $resources->where('status', '!=', 'disponible');
        if ($unavailable->isNotEmpty()) {
            return back()->withInput()->with('error', $resources->count() === 1
                ? 'Este recurso no está disponible.'
                : 'No se puede enviar la solicitud: ' . $unavailable->pluck('name')->implode(', ') . ' no está(n) disponible(s) (mantenimiento o inactivo).');
        }

        $start = $this->service->normalizeTime($data['start_time']);
        $end = $this->service->normalizeTime($data['end_time']);

        if ($data['reservation_type'] === 'unica') {
            $dates = [Carbon::parse($data['reservation_date'])->format('Y-m-d')];
        } elseif (! empty($data['dates'])) {
            $dates = collect($data['dates'])->unique()->sort()->values()->all();
        } else {
            $dates = [];
            foreach (CarbonPeriod::create($data['start_date'], $data['end_date']) as $day) {
                if (in_array($day->dayOfWeek, array_map('intval', $data['days']), true)) {
                    $dates[] = $day->format('Y-m-d');
                }
            }

            if (count($dates) === 0) {
                return back()->withInput()->with('error', 'No hay fechas válidas en el rango seleccionado.');
            }

            if (count($dates) > self::MAX_DATES) {
                return back()->withInput()->with('error', 'Una solicitud recurrente admite como máximo ' . self::MAX_DATES . ' fechas.');
            }
        }

        // Una fecha de hoy con hora que ya pasó no es válida.
        $dates = array_values(array_filter($dates, fn ($d) => Carbon::parse("$d $start")->isFuture()));
        if (count($dates) === 0) {
            return back()->withInput()->with('error', 'El horario elegido ya pasó.');
        }

        [$created, $conflicts] = $this->service->createRequests(
            auth()->user(), $resources, $dates, $start, $end, $data['activity'], $data['description'] ?? null
        );

        if ($created->isEmpty()) {
            $reason = collect($conflicts)->first();

            return back()->withInput()->with('error', count($dates) === 1
                ? $reason
                : 'Ninguna de las fechas está disponible. ' . $reason);
        }

        $this->notifyTechnicians($created->first());

        // Aviso de recepción al propio usuario (sección 11 del documento).
        auth()->user()->notify(new SystemNotice(
            'Solicitud recibida',
            "Recibimos tu solicitud de \"{$resources->pluck('name')->implode(', ')}\" ({$created->count()} fecha(s)). Un técnico la revisará antes del "
                . now()->addHours(config('cistep.review_hours'))->format('d/m/Y H:i') . '.',
            '/reservas'
        ));

        $message = $created->count() === 1
            ? 'Reserva solicitada correctamente. Un técnico la revisará.'
            : "Solicitud recurrente enviada con {$created->count()} fecha(s). Un técnico aprobará o rechazará el grupo completo.";

        if ($conflicts) {
            $list = collect($conflicts)->map(fn ($why, $d) => Carbon::parse($d)->format('d/m/Y'))->implode(', ');
            $message .= " Fechas excluidas por conflicto: {$list}.";
        }

        return back()->with('success', $message);
    }

    /**
     * Vista previa para el usuario externo: valida CADA fecha y CADA recurso en el servidor y calcula
     * el importe total antes de enviar la solicitud. No crea nada.
     */
    public function preview(Request $request)
    {
        $this->normalizeResourceInput($request);

        $data = $request->validate([
            'resource_ids' => 'required|array|min:1|max:' . self::MAX_RESOURCES,
            'resource_ids.*' => 'distinct|exists:resources,id',
            'dates' => 'required|array|min:1|max:' . self::MAX_DATES,
            'dates.*' => 'date_format:Y-m-d',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
        ]);

        $resources = $this->resourcesFromIds($data['resource_ids']);
        $start = $this->service->normalizeTime($data['start_time']);
        $end = $this->service->normalizeTime($data['end_time']);
        $price = $this->service->priceBreakdown($resources, $start, $end);

        $rows = collect($data['dates'])->unique()->sort()->values()->map(function ($date) use ($resources, $start, $end, $price) {
            $reasons = Carbon::parse("$date $start")->isPast()
                ? ['—' => 'La fecha u hora ya pasó.']
                : $this->service->unavailableReasons($resources, $date, $start, $end);

            $ok = $reasons === [];

            return [
                'date' => $date,
                'ok' => $ok,
                'reason' => $ok ? null : $this->service->describeReasons($reasons, $resources->count()),
                'reasons' => $reasons,
                'amount' => $ok ? $price['total'] : 0,
            ];
        });

        return response()->json([
            'rows' => $rows,
            'available' => $rows->where('ok', true)->count(),
            'conflicts' => $rows->where('ok', false)->count(),
            'per_date' => $price['total'],
            'lines' => $price['lines'],
            'total' => round($rows->sum('amount'), 2),
            'hours' => round(Carbon::parse($start)->diffInMinutes(Carbon::parse($end)) / 60, 2),
        ]);
    }

    /** Un técnico solo actúa sobre sus laboratorios asignados. */
    private function ownReservationOrFail($id): Reservation
    {
        $reservation = Reservation::with(['user', 'resource', 'resources'])->findOrFail($id);

        abort_unless(auth()->user()->canManageReservation($reservation), 403, 'Esta reserva no pertenece a tus laboratorios.');

        return $reservation;
    }

    public function approve($id)
    {
        $reservation = $this->ownReservationOrFail($id);

        if ($reservation->status !== Cistep::PENDIENTE) {
            return back()->with('error', 'Esta reserva ya fue atendida y no puede aprobarse nuevamente.');
        }

        // Revalida disponibilidad por si cambió algo desde la solicitud (p. ej. un bloqueo).
        foreach ($reservation->group()->where('status', Cistep::PENDIENTE) as $item) {
            $ids = $item->group()->pluck('id')->all();
            $resources = $item->allResources();
            $reasons = $this->service->unavailableReasons(
                $resources, substr((string) $item->reservation_date, 0, 10), $item->start_time, $item->end_time, $ids
            );
            if ($reasons) {
                return back()->with('error', 'No se puede aprobar: ' . $this->service->describeReasons($reasons, $resources->count()));
            }
        }

        $this->service->approve($reservation, auth()->user());

        return back()->with('success', 'Reserva aprobada correctamente.');
    }

    public function reject(Request $request, $id)
    {
        $data = $request->validate(['rejected_reason' => 'nullable|string|max:500']);

        $reservation = $this->ownReservationOrFail($id);

        if ($reservation->status !== Cistep::PENDIENTE) {
            return back()->with('error', 'Esta reserva ya fue atendida y no puede rechazarse nuevamente.');
        }

        $this->service->reject($reservation, auth()->user(), $data['rejected_reason'] ?? null);

        return back()->with('success', 'Reserva rechazada correctamente.');
    }

    public function cancel(Request $request, $id)
    {
        $data = $request->validate(['cancel_reason' => 'nullable|string|max:500']);

        $reservation = Reservation::with(['user', 'resource', 'resources'])->findOrFail($id);
        $user = auth()->user();

        if ($user->role !== 'externo' && empty($data['cancel_reason'])) {
            return back()->with('error', 'Indica el motivo de la cancelación para avisar al usuario.');
        }

        if ($denied = $this->service->cancelDenied($reservation, $user)) {
            return back()->with('error', $denied);
        }

        $this->service->cancel($reservation, $user, $data['cancel_reason'] ?? null);

        return back()->with('success', 'Reserva cancelada correctamente.');
    }

    /** Avisa a los técnicos asignados al recurso (no a los administradores). */
    private function notifyTechnicians(Reservation $reservation): void
    {
        $reservation->loadMissing(['user', 'resource', 'resources']);

        User::where('role', 'tecnico')
            ->whereHas('assignedResources', fn ($q) => $q->whereIn('resources.id', $reservation->resourceIds()))
            ->where('is_active', true)
            ->get()
            ->each(fn ($tech) => $tech->notify(new NewReservationRequest($reservation)));
    }
}
