<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Completa columnas que ya utiliza la aplicación sin recrear ni borrar tablas.
     */
    public function up(): void
    {
        if (Schema::hasTable('reservations')) {
            Schema::table('reservations', function (Blueprint $table) {
                if (! Schema::hasColumn('reservations', 'approved_by')) {
                    $table->unsignedBigInteger('approved_by')->nullable();
                }
                if (! Schema::hasColumn('reservations', 'approved_at')) {
                    $table->timestamp('approved_at')->nullable();
                }
                if (! Schema::hasColumn('reservations', 'rejected_reason')) {
                    $table->text('rejected_reason')->nullable();
                }
                if (! Schema::hasColumn('reservations', 'access_code')) {
                    $table->string('access_code')->nullable();
                }
            });

            if (Schema::hasColumn('reservations', 'access_code')) {
                try {
                    Schema::table('reservations', function (Blueprint $table) {
                        $table->unique('access_code', 'reservations_access_code_unique');
                    });
                } catch (\Throwable $e) {
                    // Puede existir ya un índice equivalente en instalaciones actualizadas.
                }
            }
        }

        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                if (! Schema::hasColumn('payments', 'comprobante_path')) {
                    $table->string('comprobante_path')->nullable();
                }
                if (! Schema::hasColumn('payments', 'validated_by')) {
                    $table->unsignedBigInteger('validated_by')->nullable();
                }
                if (! Schema::hasColumn('payments', 'validated_at')) {
                    $table->timestamp('validated_at')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        // Migración deliberadamente no destructiva: no elimina columnas ni datos.
    }
};
