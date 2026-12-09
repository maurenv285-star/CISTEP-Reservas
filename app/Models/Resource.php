<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Resource extends Model
{
    protected $fillable = [
        'laboratory_type_id',
        'name',
        'type',
        'capacity',
        'location',
        'status',
        'description',
        'hourly_rate',
        'opening_time',
        'closing_time',
        'open_days',
        'features',
    ];

    protected function casts(): array
    {
        return ['hourly_rate' => 'decimal:2'];
    }

    public function laboratoryType()
    {
        return $this->belongsTo(LaboratoryType::class);
    }

    /** Reservas donde este recurso es el principal (compatibilidad). */
    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    /** Todas las reservas que incluyen este recurso (muchos a muchos). */
    public function bookings()
    {
        return $this->belongsToMany(Reservation::class, 'reservation_resources')->withPivot(['hourly_rate', 'amount']);
    }

    public function images()
    {
        return $this->hasMany(ResourceImage::class)->orderByDesc('is_cover')->orderBy('sort')->orderBy('id');
    }

    /** URL de la foto principal, o una imagen predeterminada si no hay fotografías. */
    public function coverUrl(): string
    {
        $image = $this->relationLoaded('images') ? $this->images->first() : $this->images()->first();

        return $image ? $image->url() : self::defaultImage();
    }

    public static function defaultImage(): string
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 240"><rect width="400" height="240" fill="#e9eef3"/>'
            . '<g fill="none" stroke="#1B3A57" stroke-width="6" stroke-linecap="round" stroke-linejoin="round" opacity=".55">'
            . '<rect x="140" y="70" width="120" height="80" rx="6"/><path d="M170 170h60M200 150v20"/></g>'
            . '<text x="200" y="205" font-family="Arial" font-size="16" text-anchor="middle" fill="#1B3A57" opacity=".7">Sin fotografía</text></svg>';

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    public function blocks()
    {
        return $this->hasMany(ResourceBlock::class);
    }

    /** Técnicos asignados a este recurso/laboratorio. */
    public function technicians()
    {
        return $this->belongsToMany(User::class, 'laboratory_technicians', 'resource_id', 'user_id')->withTimestamps();
    }

    /** Características como lista (una por línea en el formulario). */
    public function featureList(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->features))));
    }

    public function isFree(): bool
    {
        return (float) $this->hourly_rate <= 0;
    }

    public function openDays(): array
    {
        return array_map('intval', array_filter(explode(',', (string) $this->open_days), 'strlen'));
    }

    public function isOpenOn(Carbon $date): bool
    {
        return in_array($date->dayOfWeek, $this->openDays(), true);
    }
}
