<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Reservation;
use App\Models\Resource;
use App\Models\ResourceBlock;
use App\Models\User;
use App\Services\ReservationService;
use App\Support\Cistep;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    public function __construct(private ReservationService $service)
    {
    }

    public function index(Request $request)
    {
        $this->service->runLifecycleThrottled();

        $user = auth()->user();

        $vista = in_array($request->vista, ['dia', 'semana', 'mes', 'agenda'], true) ? $request->vista : 'semana';
        $fecha = $request->filled('fecha') ? Carbon::parse($request->fecha) : Carbon::today();

        [$desde, $hasta] = match ($vista) {
            'dia' => [$fecha->copy()->startOfDay(), $fecha->copy()->endOfDay()],
            'semana' => [$fecha->copy()->startOfWeek(Carbon::MONDAY), $fecha->copy()->endOfWeek(Carbon::SUNDAY)],
            'mes' => [$fecha->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY), $fecha->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY)],
            default => [$fecha->copy()->startOfDay(), $fecha->copy()->addDays(30)->endOfDay()],
        };

        // Recursos visibles: el técnico solo ve los de sus laboratorios.
        $resourceQuery = Resource::with('technicians')->orderBy('name');
        if ($user->role === 'tecnico') {
            $resourceQuery->whereIn('id', $user->assignedResources()->pluck('resources.id'));
        }
        $allResources = $resourceQuery->get();

        $filtered = $allResources
            ->when($request->filled('recurso'), fn ($c) => $c->where('id', (int) $request->recurso))
            ->when($request->filled('tipo'), fn ($c) => $c->where('type', $request->tipo))
            ->when($request->filled('tecnico'), fn ($c) => $c->filter(
                fn ($r) => $r->technicians->contains('id', (int) $request->tecnico)
            ));
        $resourceIds = $filtered->pluck('id');

        $estado = $request->input('estado');
        $esBloqueo = in_array($estado, ['mantenimiento', 'bloqueo'], true);

        // Los estados de reserva filtran reservas; "mantenimiento"/"bloqueo" filtran solo bloqueos.
        $reservations = $esBloqueo ? collect() : Reservation::with(['user', 'resource', 'resources'])
            ->involvingResources($resourceIds)
            ->whereBetween('reservation_date', [$desde->toDateString(), $hasta->toDateString()])
            ->when(
                $estado,
                fn ($q) => $q->where('status', $estado),
                // Sin filtro de estado: solo lo que ocupa el horario o ya ocurrió.
                fn ($q) => $q->whereIn('status', [Cistep::PENDIENTE, Cistep::APROBADA_PAGO, Cistep::CONFIRMADA, Cistep::COMPLETADA])
            )
            ->when($request->filled('desde_hora'), fn ($q) => $q->where('end_time', '>', $request->desde_hora))
            ->when($request->filled('hasta_hora'), fn ($q) => $q->where('start_time', '<', $request->hasta_hora))
            ->get();

        $blocks = ($estado && ! $esBloqueo) ? collect() : ResourceBlock::with('resource')
            ->whereIn('resource_id', $resourceIds)
            ->whereBetween('block_date', [$desde->toDateString(), $hasta->toDateString()])
            ->when($esBloqueo, fn ($q) => $q->where('type', $estado))
            ->when($request->filled('desde_hora'), fn ($q) => $q->where('end_time', '>', $request->desde_hora))
            ->when($request->filled('hasta_hora'), fn ($q) => $q->where('start_time', '<', $request->hasta_hora))
            ->get();

        // Eventos unificados. El usuario externo no ve datos de otras personas.
        $events = collect();

        foreach ($reservations as $r) {
            $own = $user->role !== 'externo' || $r->user_id === $user->id;
            $key = substr((string) $r->reservation_date, 0, 10);
            $all = $r->allResources();

            // Una solicitud con varios recursos aparece en la fila de CADA recurso (filtrado) que ocupa.
            foreach ($all->whereIn('id', $resourceIds->all()) as $res) {
                $others = $all->where('id', '!=', $res->id)->pluck('name');

                $events->push([
                    'date' => $key,
                    'start' => substr($r->start_time, 0, 5),
                    'end' => substr($r->end_time, 0, 5),
                    'resource_id' => $res->id,
                    'resource' => $res->name,
                    'kind' => $r->status,
                    'label' => $own ? Cistep::reservationLabel($r->status) : 'Ocupado',
                    'title' => $own
                        ? "{$r->activity} · {$r->user->name}" . ($others->isNotEmpty() ? ' · junto con ' . $others->implode(', ') : '')
                        : 'Horario ocupado',
                    'color' => Cistep::calendarColor($r->status),
                ]);
            }
        }

        foreach ($blocks as $b) {
            $events->push([
                'date' => $b->block_date->format('Y-m-d'),
                'start' => substr($b->start_time, 0, 5),
                'end' => substr($b->end_time, 0, 5),
                'resource_id' => $b->resource_id,
                'resource' => $b->resource->name,
                'kind' => $b->type,
                'label' => $b->type === 'mantenimiento' ? 'Mantenimiento' : 'Bloqueado',
                'title' => $user->role === 'externo' ? 'No disponible' : ($b->reason ?: 'Sin motivo indicado'),
                'color' => Cistep::calendarColor($b->type),
                'block_id' => $b->id,
            ]);
        }

        $events = $events->sortBy(fn ($e) => $e['date'] . $e['start'])->values();

        $technicians = in_array($user->role, ['admin', 'gerente'], true)
            ? User::where('role', 'tecnico')->orderBy('name')->get()
            : collect();

        // Bloqueos recientes/futuros para que el técnico pueda quitarlos.
        $manageBlocks = $user->role === 'tecnico'
            ? ResourceBlock::with('resource')->whereIn('resource_id', $allResources->pluck('id'))
                ->where('block_date', '>=', Carbon::today()->toDateString())
                ->orderBy('block_date')->orderBy('start_time')->get()
            : collect();

        return view('calendario', [
            'vista' => $vista,
            'fecha' => $fecha,
            'desde' => $desde,
            'hasta' => $hasta,
            'events' => $events,
            'resources' => $filtered->values(),
            'allResources' => $allResources,
            'technicians' => $technicians,
            'manageBlocks' => $manageBlocks,
        ]);
    }

    public function storeBlock(Request $request)
    {
        $data = $request->validate([
            'resource_id' => 'required|exists:resources,id',
            'block_date' => 'required|date|after_or_equal:today',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'type' => 'required|in:mantenimiento,bloqueo',
            'reason' => 'nullable|string|max:500',
        ]);

        abort_unless(auth()->user()->isTechnicianOf((int) $data['resource_id']), 403, 'Ese recurso no pertenece a tus laboratorios.');

        $resource = Resource::findOrFail($data['resource_id']);

        // El bloqueo debe caer dentro del horario de atención del recurso.
        if (! $resource->isOpenOn(Carbon::parse($data['block_date']))) {
            return back()->withInput()->with('error', 'El recurso no atiende ese día de la semana; no hace falta bloquearlo.');
        }
        if ($data['start_time'] < $resource->opening_time || $data['end_time'] > $resource->closing_time) {
            return back()->withInput()->with('error', "El bloqueo debe estar dentro del horario de atención ({$resource->opening_time} a {$resource->closing_time}).");
        }

        // No se permiten bloqueos superpuestos.
        $overlap = ResourceBlock::where('resource_id', $resource->id)
            ->whereDate('block_date', $data['block_date'])
            ->where('start_time', '<', $data['end_time'])
            ->where('end_time', '>', $data['start_time'])
            ->exists();
        if ($overlap) {
            return back()->withInput()->with('error', 'Ya existe un bloqueo o mantenimiento que se superpone con ese horario.');
        }

        // No se puede bloquear un horario que ya tiene reservas que lo retienen.
        $clash = Reservation::involvingResources([$data['resource_id']])
            ->whereDate('reservation_date', $data['block_date'])
            ->whereIn('status', $this->service->holdingStatuses())
            ->where('start_time', '<', $data['end_time'])
            ->where('end_time', '>', $data['start_time'])
            ->exists();

        if ($clash) {
            return back()->with('error', 'Ese horario ya tiene reservas. Cancélalas primero (avisando al usuario) y luego registra el bloqueo.');
        }

        $block = ResourceBlock::create($data + ['created_by' => auth()->id()]);

        ActivityLog::record('bloqueo.creado', "Registró {$block->type} en {$block->resource->name} el {$block->block_date->format('d/m/Y')} {$block->start_time}-{$block->end_time}.", $block);

        return back()->with('success', 'Horario bloqueado correctamente.');
    }

    public function destroyBlock($id)
    {
        $block = ResourceBlock::with('resource')->findOrFail($id);

        abort_unless(auth()->user()->isTechnicianOf($block->resource_id), 403, 'Ese bloqueo no pertenece a tus laboratorios.');

        ActivityLog::record('bloqueo.eliminado', "Quitó {$block->type} de {$block->resource->name} del {$block->block_date->format('d/m/Y')}.", $block);
        $block->delete();

        return back()->with('success', 'Bloqueo eliminado.');
    }
}
