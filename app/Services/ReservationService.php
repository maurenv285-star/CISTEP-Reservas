<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Resource;
use App\Models\ResourceBlock;
use App\Models\User;
use App\Notifications\ReservationApproved;
use App\Notifications\ReservationRejected;
use App\Notifications\SystemNotice;
use App\Support\Cistep;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReservationService
{
    public const REQUEST_STATUS_PRIORITY = [Cistep::PENDIENTE, Cistep::APROBADA_PAGO, Cistep::CONFIRMADA];

    /** Una fila por solicitud. Si sus fechas difieren, se prioriza el estado que requiere atención. */
    public function requestRows(Collection $reservations): Collection
    {
        return $reservations->groupBy(fn (Reservation $reservation) => $reservation->recurrence_group_id === null
            ? 'reservation:' . $reservation->id
            : 'group:' . $reservation->recurrence_group_id)
            ->map(function (Collection $group) {
                foreach (self::REQUEST_STATUS_PRIORITY as $status) {
                    if ($reservation = $group->firstWhere('status', $status)) {
                        return $reservation;
                    }
                }

                return $group->first();
            })->values();
    }

    /** Estados que retienen el horario. */
    public function holdingStatuses(): array
    {
        $statuses = [Cistep::APROBADA_PAGO, Cistep::CONFIRMADA];

        if (config('cistep.pending_holds_slot')) {
            $statuses[] = Cistep::PENDIENTE;
        }

        return $statuses;
    }

    public function normalizeTime(string $time): string
    {
        return Carbon::parse($time)->format('H:i');
    }

    /**
     * Devuelve el motivo por el que un horario NO está disponible, o null si
     * está libre. Se ejecuta siempre en el servidor.
     */
    public function unavailableReason(Resource $resource, string $date, string $start, string $end, array $ignoreIds = []): ?string
    {
        $day = Carbon::parse($date);

        if ($resource->status !== 'disponible') {
            return 'El recurso no está disponible.';
        }

        if (! $resource->isOpenOn($day)) {
            return 'El recurso no atiende ese día de la semana.';
        }

        if ($start < $resource->opening_time || $end > $resource->closing_time) {
            return "El horario debe estar dentro de la atención ({$resource->opening_time} a {$resource->closing_time}).";
        }

        $block = ResourceBlock::where('resource_id', $resource->id)
            ->whereDate('block_date', $date)
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start)
            ->first();

        if ($block) {
            return $block->type === 'mantenimiento'
                ? 'El recurso está en mantenimiento en ese horario.'
                : 'El recurso está bloqueado en ese horario.';
        }

        $overlap = Reservation::involvingResources([$resource->id])
            ->whereDate('reservation_date', $date)
            ->whereIn('status', $this->holdingStatuses())
            ->when($ignoreIds, fn ($q) => $q->whereNotIn('id', $ignoreIds))
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start)
            ->exists();

        return $overlap ? 'Ya existe una reserva en ese horario.' : null;
    }

    /**
     * Revisa CADA recurso de la solicitud por separado. Devuelve [nombre del recurso => motivo]
     * solo de los que tienen problema (vacío si todos están libres).
     */
    public function unavailableReasons(iterable $resources, string $date, string $start, string $end, array $ignoreIds = []): array
    {
        $out = [];
        foreach ($resources as $resource) {
            if ($reason = $this->unavailableReason($resource, $date, $start, $end, $ignoreIds)) {
                $out[$resource->name] = $reason;
            }
        }

        return $out;
    }

    /** Texto para el usuario. Con un solo recurso es el motivo simple; con varios, dice cuál falla. */
    public function describeReasons(array $reasons, int $resourceCount): string
    {
        if ($resourceCount <= 1) {
            return (string) collect($reasons)->first();
        }

        return collect($reasons)->map(fn ($why, $name) => "{$name}: {$why}")->implode(' · ');
    }

    /** Importe de cada recurso y total de la solicitud para un horario (siempre calculado en el servidor). */
    public function priceBreakdown(iterable $resources, string $start, string $end): array
    {
        $lines = [];
        $total = 0.0;
        foreach ($resources as $resource) {
            $amount = $this->amountFor($resource, $start, $end);
            $lines[] = ['id' => $resource->id, 'name' => $resource->name, 'rate' => (float) $resource->hourly_rate, 'amount' => $amount];
            $total += $amount;
        }

        return ['lines' => $lines, 'total' => round($total, 2)];
    }

    /** Costo = horas × tarifa vigente (sección 8). */
    public function amountFor(Resource $resource, string $start, string $end): float
    {
        $minutes = Carbon::parse($start)->diffInMinutes(Carbon::parse($end));

        return round(($minutes / 60) * (float) $resource->hourly_rate, 2);
    }

    /**
     * Crea una solicitud (o varias fechas recurrentes) con UNO O VARIOS recursos dentro de una
     * transacción que bloquea todos los recursos. Una fecha solo se crea si TODOS los recursos
     * están libres; si alguno falla, la fecha se excluye e informa cuál recurso presenta el conflicto.
     * Devuelve [creadas, conflictos[fecha => motivo]].
     */
    public function createRequests(User $user, $resources, array $dates, string $start, string $end, string $activity, ?string $description): array
    {
        $resources = collect($resources instanceof Resource ? [$resources] : $resources)->values();
        $ids = $resources->pluck('id')->all();
        $primary = $resources->first();

        $created = collect();
        $conflicts = [];
        $groupId = count($dates) > 1 ? (string) Str::uuid() : null;

        DB::transaction(function () use ($user, $resources, $ids, $primary, $dates, $start, $end, $activity, $description, $groupId, &$created, &$conflicts) {
            // Siempre en el mismo orden para evitar bloqueos cruzados entre solicitudes simultáneas.
            Resource::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();

            foreach ($dates as $date) {
                if ($reasons = $this->unavailableReasons($resources, $date, $start, $end)) {
                    $conflicts[$date] = $this->describeReasons($reasons, $resources->count());
                    continue;
                }

                $reservation = Reservation::create([
                    'user_id' => $user->id,
                    'resource_id' => $primary->id,
                    'reservation_date' => $date,
                    'start_time' => $start,
                    'end_time' => $end,
                    'activity' => $activity,
                    'description' => $description,
                    'status' => Cistep::PENDIENTE,
                    'review_deadline' => now()->addHours(config('cistep.review_hours')),
                    'recurrence_group_id' => $groupId,
                ]);
                $reservation->resources()->syncWithoutDetaching($ids);

                $created->push($reservation);
            }

            // Si quedó una sola fecha libre, deja de ser un grupo.
            if ($created->count() === 1 && $groupId) {
                $created->first()->update(['recurrence_group_id' => null]);
            }
        });

        return [$created, $conflicts];
    }

    /** Aprueba la solicitud (o todo el grupo recurrente) y calcula el costo. */
    public function approve(Reservation $reservation, User $by): Reservation
    {
        DB::transaction(function () use ($reservation, $by) {
            $group = $reservation->group()->where('status', Cistep::PENDIENTE);

            // Costo de CADA recurso de CADA fecha (tarifa vigente hoy, que queda congelada);
            // la solicitud completa tiene un solo total y un solo pago.
            $total = 0;
            foreach ($group as $item) {
                $sum = 0.0;
                foreach ($item->allResources() as $resource) {
                    $line = $this->amountFor($resource, $item->start_time, $item->end_time);
                    $item->resources()->updateExistingPivot($resource->id, ['hourly_rate' => $resource->hourly_rate, 'amount' => $line]);
                    $sum += $line;
                }
                $item->amount = round($sum, 2);
                $total += (float) $item->amount;
            }

            foreach ($group as $item) {
                $data = [
                    'amount' => $item->amount,
                    'approved_by' => $by->id,
                    'approved_at' => now(),
                    'rejected_reason' => null,
                    'review_deadline' => null,
                ];

                if ($total <= 0) {
                    // Recurso gratuito: se omite el pago.
                    $data += [
                        'status' => Cistep::CONFIRMADA,
                        'access_code' => $this->newAccessCode(),
                        'payment_deadline' => null,
                    ];
                } else {
                    $data += [
                        'status' => Cistep::APROBADA_PAGO,
                        'payment_deadline' => now()->addHours(config('cistep.payment_hours')),
                    ];
                }

                $item->update($data);
            }

            if ($total > 0) {
                Payment::create([
                    'reservation_id' => $group->first()->id,
                    'amount' => $total,
                    'voucher_code' => 'VCH-' . now()->format('Y') . '-' . strtoupper(Str::random(6)),
                    'status' => Cistep::SIN_COMPROBANTE,
                ]);
            }
        });

        $reservation->refresh()->load(['user', 'resource', 'resources']);
        $reservation->user?->notify(new ReservationApproved($reservation));

        ActivityLog::record('reserva.aprobada', "Aprobó la reserva #{$reservation->id} de {$reservation->resourceNames()}.", $reservation);

        return $reservation;
    }

    public function reject(Reservation $reservation, User $by, ?string $reason): Reservation
    {
        DB::transaction(function () use ($reservation, $by, $reason) {
            foreach ($reservation->group()->where('status', Cistep::PENDIENTE) as $item) {
                $item->update([
                    'status' => Cistep::RECHAZADA,
                    'rejected_reason' => $reason,
                    'approved_by' => $by->id,
                    'approved_at' => now(),
                    'review_deadline' => null,
                ]);
            }
        });

        $reservation->refresh()->load(['user', 'resource', 'resources']);
        $reservation->user?->notify(new ReservationRejected($reservation));

        ActivityLog::record('reserva.rechazada', "Rechazó la reserva #{$reservation->id} de {$reservation->resourceNames()}.", $reservation);

        return $reservation;
    }

    /** ¿Puede esta persona cancelar la reserva? Devuelve null si sí, o el motivo si no. */
    public function cancelDenied(Reservation $reservation, User $by): ?string
    {
        if (! in_array($reservation->status, [Cistep::PENDIENTE, Cistep::APROBADA_PAGO, Cistep::CONFIRMADA], true)) {
            return 'Esta reserva ya no se puede cancelar.';
        }

        return match ($by->role) {
            'gerente' => null,
            'tecnico' => $by->canManageReservation($reservation) ? null : 'Esta reserva no pertenece a tus laboratorios.',
            'externo' => $this->externalCancelDenied($reservation, $by),
            default => 'No tienes permiso para cancelar reservas.',
        };
    }

    private function externalCancelDenied(Reservation $reservation, User $by): ?string
    {
        if ($reservation->user_id !== $by->id) {
            return 'Solo puedes cancelar tus propias reservas.';
        }

        $limit = $reservation->startsAt()->subHours(config('cistep.cancel_min_hours'));

        if ($reservation->status !== Cistep::PENDIENTE && now()->greaterThan($limit)) {
            return 'El plazo de cancelación venció (' . config('cistep.cancel_min_hours') . ' horas antes del inicio).';
        }

        return null;
    }

    public function cancel(Reservation $reservation, User $by, ?string $reason): Reservation
    {
        $reservation->update([
            'status' => Cistep::CANCELADA,
            'cancelled_by' => $by->id,
            'cancelled_at' => now(),
            'cancel_reason' => $reason,
            'review_deadline' => null,
            'payment_deadline' => null,
        ]);

        $reservation->load(['user', 'resource', 'resources']);

        if ($by->id !== $reservation->user_id) {
            $reservation->user?->notify(new SystemNotice(
                'Reserva cancelada',
                "Tu reserva de \"{$reservation->resourceNames()}\" del " . Carbon::parse($reservation->reservation_date)->format('d/m/Y')
                    . ' fue cancelada por el personal.' . ($reason ? " Motivo: {$reason}" : ''),
                '/reservas'
            ));
        }

        ActivityLog::record('reserva.cancelada', "Canceló la reserva #{$reservation->id} de {$reservation->resourceNames()}.", $reservation);

        return $reservation;
    }

    /**
     * Vencimientos automáticos: libera horarios retenidos y marca completadas.
     * Devuelve cuántas reservas cambiaron.
     */
    public function runLifecycle(): int
    {
        $changed = 0;

        // 1) Pendientes sin revisión a tiempo, o cuyo horario ya empezó.
        Reservation::with(['user', 'resource', 'resources'])->where('status', Cistep::PENDIENTE)->get()
            ->each(function (Reservation $r) use (&$changed) {
                if (($r->review_deadline && $r->review_deadline->isPast()) || $r->startsAt()->isPast()) {
                    $changed += (int) $this->expire($r, 'venció el plazo de revisión');
                }
            });

        // 2) Aprobadas sin pago a tiempo (un comprobante "en revisión" no vence).
        Reservation::with(['user', 'resource', 'resources'])->where('status', Cistep::APROBADA_PAGO)->get()
            ->each(function (Reservation $r) use (&$changed) {
                $overdue = $r->payment_deadline && $r->payment_deadline->isPast();
                $needsReceipt = in_array($r->payment_status, [Cistep::SIN_COMPROBANTE, Cistep::OBSERVADO, Cistep::PAGO_RECHAZADO], true);

                if (($overdue && $needsReceipt) || $r->startsAt()->isPast()) {
                    $changed += (int) $this->expire($r, 'venció el plazo de pago');
                }
            });

        // 3) Confirmadas cuyo horario ya terminó.
        $changed += Reservation::where('status', Cistep::CONFIRMADA)->get()
            ->filter(fn (Reservation $r) => $r->endsAt()->isPast())
            ->each(fn (Reservation $r) => $r->update(['status' => Cistep::COMPLETADA]))
            ->count();

        return $changed;
    }

    private function expire(Reservation $r, string $why): bool
    {
        if (! Reservation::whereKey($r->id)->where('status', $r->status)->update(['status' => Cistep::EXPIRADA])) {
            return false;
        }

        $r->user?->notify(new SystemNotice(
            'Reserva expirada',
            "Tu reserva de \"{$r->resourceNames()}\" del " . Carbon::parse($r->reservation_date)->format('d/m/Y')
                . " expiró: {$why}. El horario fue liberado.",
            '/reservas'
        ));

        return true;
    }

    /** Ejecuta los vencimientos como máximo una vez por minuto (además del scheduler). */
    public function runLifecycleThrottled(): void
    {
        if (Cache::add('cistep.lifecycle.last-run', 1, 60)) {
            $this->runLifecycle();
        }
    }

    public function newAccessCode(): string
    {
        do {
            $code = 'CISTEP-' . strtoupper(Str::random(10));
        } while (Reservation::where('access_code', $code)->exists());

        return $code;
    }
}
