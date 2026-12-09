<?php

namespace App\Models;

use App\Support\Cistep;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    public const CASH = 'efectivo';
    public const DIGITAL = 'digital';

    private const AWAITING_PAYMENT_STATUSES = [Cistep::SIN_COMPROBANTE, Cistep::OBSERVADO, Cistep::PAGO_RECHAZADO];

    protected $fillable = [
        'reservation_id',
        'amount',
        'voucher_code',
        'qr_code',
        'comprobante_path',
        'status',
        'method',
        'received_by',
        'validated_by',
        'validated_at',
        'review_note',
    ];

    protected function casts(): array
    {
        return [
            'validated_at' => 'datetime',
        ];
    }

    public function reservation()
    {
        return $this->belongsTo(Reservation::class);
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->whereHas('reservation', fn (Builder $reservation) => $reservation->where('user_id', $userId));
    }

    public function scopeAwaitingPayment(Builder $query): Builder
    {
        return $query->where('amount', '>', 0)->whereIn('status', self::AWAITING_PAYMENT_STATUSES)
            ->whereHas('reservation', fn (Builder $reservation) => $reservation->where('status', Cistep::APROBADA_PAGO)
                ->where('amount', '>', 0)
                ->where(fn (Builder $deadline) => $deadline->whereNull('payment_deadline')->orWhere('payment_deadline', '>=', now())));
    }

    public function validatedBy()
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function receivedBy()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function confirmationActor(): ?User
    {
        if ($this->status !== Cistep::VALIDADO) {
            return null;
        }

        return $this->method === self::CASH
            ? ($this->receivedBy ?? $this->validatedBy)
            : $this->validatedBy;
    }

    public function receipts()
    {
        return $this->hasMany(PaymentReceipt::class)->orderByDesc('id');
    }

    public function refund()
    {
        return $this->hasOne(Refund::class);
    }

    /** Todas las reservas cubiertas por este pago (una, o el grupo recurrente). */
    public function coveredReservations()
    {
        $reservation = $this->reservation;

        if ($reservation && $reservation->recurrence_group_id) {
            return Reservation::where('recurrence_group_id', $reservation->recurrence_group_id)->get();
        }

        return collect([$reservation])->filter();
    }

    /**
     * Desglose por recurso de lo que cubre este pago (suma de todas las fechas del grupo).
     * Devuelve filas ['resource' => Resource, 'amount' => float, 'dates' => int].
     */
    public function resourceBreakdown(): \Illuminate\Support\Collection
    {
        $rows = [];
        foreach ($this->coveredReservations() as $reservation) {
            $reservation->loadMissing('resources');
            foreach ($reservation->allResources() as $resource) {
                $rows[$resource->id] ??= ['resource' => $resource, 'amount' => 0.0, 'dates' => 0];
                $rows[$resource->id]['amount'] += (float) ($resource->pivot?->amount ?? 0);
                $rows[$resource->id]['dates']++;
            }
        }

        return collect(array_values($rows))->sortBy(fn ($r) => $r['resource']->name)->values();
    }

    /** ¿Admite cargar un comprobante nuevo? */
    public function acceptsReceipt(): bool
    {
        return in_array($this->status, self::AWAITING_PAYMENT_STATUSES, true);
    }

    public function canChooseMethod(): bool
    {
        return $this->method !== self::CASH && $this->acceptsReceipt() && $this->hasOpenPaymentWindow();
    }

    public function isAwaitingCash(): bool
    {
        return $this->method === self::CASH && $this->status === Cistep::SIN_COMPROBANTE;
    }

    public function canReceiveCash(): bool
    {
        return $this->isAwaitingCash() && $this->hasOpenPaymentWindow();
    }

    public function cashCollectionRecipients(): Collection
    {
        $technicians = $this->cashCollectionTechnicians()->get();

        return $technicians->isNotEmpty()
            ? $technicians
            : User::where('role', 'gerente')->where('is_active', true)->get();
    }

    public function canCollectCash(User $user): bool
    {
        return $user->is_active !== false && match ($user->role) {
            'tecnico' => $this->cashCollectionTechnicians()->whereKey($user->id)->exists(),
            'gerente' => ! $this->cashCollectionTechnicians()->exists(),
            default => false,
        };
    }

    private function cashCollectionTechnicians(): Builder
    {
        return User::where('role', 'tecnico')->where('is_active', true)
            ->whereHas('assignedResources', fn ($query) => $query->whereIn('resources.id', $this->reservation->resourceIds()));
    }

    private function hasOpenPaymentWindow(): bool
    {
        $reservation = $this->reservation;

        return $reservation !== null && (float) $this->amount > 0
            && (float) $reservation->amount > 0
            && $reservation->status === Cistep::APROBADA_PAGO
            && ! $reservation->payment_deadline?->isPast();
    }

    public function getMethodLabelAttribute(): ?string
    {
        return match (true) {
            $this->method === self::CASH => 'Efectivo',
            $this->method === self::DIGITAL || filled($this->comprobante_path) => 'Digital',
            default => null,
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->isAwaitingCash()
            ? 'Pendiente de recibir efectivo'
            : Cistep::paymentLabel($this->status);
    }
}
