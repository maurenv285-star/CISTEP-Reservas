<?php

namespace App\Models;

use App\Support\Cistep;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Reservation extends Model
{
    protected $fillable = [
        'user_id',
        'resource_id',
        'reservation_date',
        'start_time',
        'end_time',
        'activity',
        'description',
        'status',
        'approved_by',
        'approved_at',
        'rejected_reason',
        'access_code',
        'amount',
        'review_deadline',
        'payment_deadline',
        'recurrence_group_id',
        'cancelled_by',
        'cancelled_at',
        'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'review_deadline' => 'datetime',
            'payment_deadline' => 'datetime',
            'cancelled_at' => 'datetime',
            'amount' => 'decimal:2',
        ];
    }

    /**
     * Garantiza que el recurso principal siempre figure en la tabla intermedia, incluso
     * si alguien crea una reserva "a la antigua" con solo resource_id (compatibilidad).
     */
    protected static function booted(): void
    {
        static::created(function (Reservation $r) {
            if ($r->resource_id) {
                DB::table('reservation_resources')->insertOrIgnore([
                    'reservation_id' => $r->id,
                    'resource_id' => $r->resource_id,
                    'amount' => (float) ($r->amount ?? 0),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** Recurso principal (el primero de la solicitud). Se conserva por compatibilidad. */
    public function resource()
    {
        return $this->belongsTo(Resource::class);
    }

    /** Todos los recursos de la solicitud (relación muchos a muchos). */
    public function resources()
    {
        return $this->belongsToMany(Resource::class, 'reservation_resources')
            ->withPivot(['hourly_rate', 'amount'])
            ->withTimestamps()
            ->orderBy('resources.name');
    }

    /** Recursos de la solicitud; si faltara la tabla intermedia, cae al recurso principal. */
    public function allResources(): Collection
    {
        $list = $this->relationLoaded('resources') ? $this->resources : $this->resources()->get();

        if ($list->isEmpty() && $this->resource_id) {
            $this->loadMissing('resource');

            return collect([$this->resource])->filter();
        }

        return $list;
    }

    /** "Laboratorio A, Proyector, Equipo de sonido" */
    public function resourceNames(string $separator = ', '): string
    {
        return $this->allResources()->pluck('name')->implode($separator) ?: '—';
    }

    public function resourceIds(): array
    {
        return $this->allResources()->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    /** Reservas que incluyen alguno de estos recursos. */
    public function scopeInvolvingResources($query, $ids)
    {
        $ids = collect($ids)->map(fn ($i) => (int) $i)->all();

        // También considera el recurso principal: así una reserva antigua sin fila en la tabla
        // intermedia (aún no migrada) sigue siendo visible y sigue bloqueando su horario.
        return $query->where(function ($q) use ($ids) {
            $q->whereIn('reservations.id', DB::table('reservation_resources')->whereIn('resource_id', $ids)->select('reservation_id'))
                ->orWhereIn('reservations.resource_id', $ids);
        });
    }

    public function payment()
    {
        return $this->hasOne(Payment::class);
    }

    /**
     * Texto del QR de acceso de demostración. Identifica la solicitud completa (todos sus recursos)
     * sin incluir datos personales. No es un QR bancario ni un comprobante de pago.
     */
    public function qrPayload(): string
    {
        $date = Carbon::parse(substr((string) $this->reservation_date, 0, 10))->format('Ymd');

        return implode('|', [
            'CISTEP', 'DEMO', $this->access_code ?: 'R' . $this->id,
            $this->allResources()->count() . 'R',
            $date, substr($this->start_time, 0, 5) . '-' . substr($this->end_time, 0, 5),
        ]);
    }

    public function startsAt(): Carbon
    {
        return Carbon::parse(substr((string) $this->reservation_date, 0, 10) . ' ' . substr($this->start_time, 0, 5));
    }

    public function endsAt(): Carbon
    {
        return Carbon::parse(substr((string) $this->reservation_date, 0, 10) . ' ' . substr($this->end_time, 0, 5));
    }

    public function durationHours(): float
    {
        return round($this->startsAt()->diffInMinutes($this->endsAt()) / 60, 2);
    }

    /** Reservas del mismo grupo recurrente (incluye esta). */
    public function group()
    {
        if (! $this->recurrence_group_id) {
            return collect([$this]);
        }

        return static::where('recurrence_group_id', $this->recurrence_group_id)->orderBy('reservation_date')->get();
    }

    /** Pago que cubre esta reserva (propio o, si es recurrente, el del grupo). */
    public function effectivePayment(): ?Payment
    {
        if ($this->relationLoaded('payment') && $this->payment) {
            return $this->payment;
        }

        $own = $this->payment()->first();
        if ($own || ! $this->recurrence_group_id) {
            return $own;
        }

        $ids = static::where('recurrence_group_id', $this->recurrence_group_id)->pluck('id');

        return Payment::whereIn('reservation_id', $ids)->first();
    }

    /**
     * Estado del pago (sección 4.2). Se deriva del registro de pago, para que
     * no exista un segundo dato que pueda quedar desactualizado.
     */
    public function getPaymentStatusAttribute(): string
    {
        if ((float) $this->amount <= 0) {
            return 'no_aplica';
        }

        return $this->effectivePayment()?->status ?? 'sin_comprobante';
    }

    /** Abre un borrador en WhatsApp con las fechas confirmadas de la solicitud. */
    public function whatsappUrl(?Collection $dates = null): ?string
    {
        $storedPhone = trim((string) $this->user?->phone);
        if (! preg_match('/^\+?[0-9\s().-]+$/D', $storedPhone)) {
            return null;
        }

        $phone = preg_replace('/\D+/', '', $storedPhone);
        if (! str_starts_with($storedPhone, '+')) {
            if (str_starts_with($phone, '00')) {
                $phone = substr($phone, 2);
            } elseif (preg_match('/^[1-9][0-9]{7}$/D', $phone)) {
                $phone = config('cistep.country_code') . $phone;
            }
        }

        if (! preg_match('/^[1-9][0-9]{7,14}$/D', $phone) || (str_starts_with($phone, '591') && strlen($phone) !== 11)) {
            return null;
        }

        $confirmed = ($dates ?? $this->group())->where('user_id', $this->user_id)
            ->where('status', Cistep::CONFIRMADA)->sortBy('reservation_date');
        if ($confirmed->isEmpty()) {
            return null;
        }

        $resources = $confirmed->mapWithKeys(fn (self $date) => [$date->id => $date->resourceNames()]);
        $sharedResources = $resources->unique()->count() === 1;
        $lines = $confirmed->map(function (self $date) use ($resources, $sharedResources) {
            $start = $date->startsAt();
            $resource = $sharedResources ? '' : ' · ' . $resources->get($date->id);
            $code = $date->access_code ?: 'R' . $date->id;

            return '- ' . $start->format('d/m/Y') . ' de ' . $start->format('H:i') . ' a ' . $date->endsAt()->format('H:i')
                . $resource . ' · Código de reserva ' . $code;
        });

        $text = "Hola {$this->user->name}, su reserva en el CISTEP está confirmada.";
        if ($sharedResources) {
            $text .= "\nRecursos reservados · " . $resources->first();
        }
        $text .= "\n\n" . ($confirmed->count() === 1 ? 'Fecha confirmada' : 'Fechas confirmadas') . "\n" . $lines->implode("\n");

        return 'https://wa.me/' . $phone . '?text=' . rawurlencode($text);
    }
}
