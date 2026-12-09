<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resource_id')->constrained('resources')->cascadeOnDelete();

            $table->date('reservation_date');
            $table->time('start_time');
            $table->time('end_time');

            $table->string('activity');
            $table->text('description')->nullable();

            $table->string('status')->default('pendiente');
            // pendiente, aprobada, rechazada, cancelada, pagada

            // Trazabilidad de la decisión del administrador.
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejected_reason')->nullable();

            // Código de acceso / QR. Se genera cuando la reserva queda
            // confirmada: inmediatamente si es interna (técnico/admin),
            // o tras validarse el pago si es de un usuario externo.
            $table->string('access_code')->nullable()->unique();

            $table->timestamps();

            // Acelera la búsqueda de conflictos de horario (resource_id + fecha),
            // que es la consulta más frecuente del sistema.
            $table->index(['resource_id', 'reservation_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
