<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reservas con varios recursos (relación muchos a muchos). ADITIVA e idempotente:
 *  - reservation_resources: tabla intermedia (una fila por recurso de cada reserva);
 *  - respalda las reservas antiguas: cada una recibe su fila con su recurso y su monto;
 *  - resources.features: características de cada recurso;
 *  - users.is_active: permite desactivar cuentas sin borrarlas;
 *  - settings: parámetros generales editables por el administrador.
 * reservations.resource_id se conserva como "recurso principal" (compatibilidad).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('reservation_resources')) {
            Schema::create('reservation_resources', function (Blueprint $t) {
                $t->id();
                $t->foreignId('reservation_id')->constrained('reservations')->cascadeOnDelete();
                $t->foreignId('resource_id')->constrained('resources');
                $t->decimal('hourly_rate', 10, 2)->nullable();   // tarifa congelada al aprobar
                $t->decimal('amount', 10, 2)->default(0);        // costo de este recurso en esta reserva
                $t->timestamps();

                $t->unique(['reservation_id', 'resource_id']);
                $t->index('resource_id');
            });
        }

        // Respaldo de las reservas existentes: nada se borra ni se modifica en reservations.
        $now = now()->toDateTimeString();
        DB::insert(
            'INSERT INTO reservation_resources (reservation_id, resource_id, hourly_rate, amount, created_at, updated_at)
             SELECT r.id, r.resource_id, NULL, COALESCE(r.amount, 0), ?, ?
             FROM reservations r
             WHERE r.resource_id IS NOT NULL
               AND NOT EXISTS (SELECT 1 FROM reservation_resources rr WHERE rr.reservation_id = r.id AND rr.resource_id = r.resource_id)',
            [$now, $now]
        );

        // Características del recurso (una por línea): "30 computadoras", "Aire acondicionado"…
        if (! Schema::hasColumn('resources', 'features')) {
            Schema::table('resources', function (Blueprint $t) {
                $t->text('features')->nullable();
            });
        }

        if (! Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', function (Blueprint $t) {
                $t->boolean('is_active')->default(true)->after('role');
            });
        }

        if (! Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $t) {
                $t->string('key')->primary();
                $t->text('value')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        // Intencionalmente vacío: no se descartan tablas ni datos.
    }
};
