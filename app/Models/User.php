<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'phone', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    /** Recursos/laboratorios que tiene asignados (solo aplica a técnicos). */
    public function assignedResources()
    {
        return $this->belongsToMany(Resource::class, 'laboratory_technicians', 'user_id', 'resource_id')->withTimestamps();
    }

    public function isTechnicianOf(int $resourceId): bool
    {
        return $this->role === 'tecnico'
            && $this->assignedResources()->where('resources.id', $resourceId)->exists();
    }

    /** Ids de los recursos que atiende este técnico. */
    public function assignedResourceIds(): array
    {
        return $this->assignedResources()->pluck('resources.id')->map(fn ($i) => (int) $i)->all();
    }

    /**
     * Un técnico actúa sobre una solicitud si atiende AL MENOS UNO de sus recursos.
     * La aprobación o el rechazo es de toda la solicitud (un solo flujo).
     */
    public function canManageReservation(Reservation $reservation): bool
    {
        return $this->role === 'tecnico'
            && array_intersect($this->assignedResourceIds(), $reservation->resourceIds()) !== [];
    }

    /** ¿Puede este técnico gestionar el recurso? Los recursos sin ningún técnico asignado quedan libres para cualquier técnico. */
    public function canManageResource(Resource $resource): bool
    {
        if ($this->role !== 'tecnico') {
            return false;
        }

        return ! $resource->technicians()->exists() || $this->isTechnicianOf($resource->id);
    }
}
