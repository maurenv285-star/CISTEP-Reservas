<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Correcciones del documento "CISTEP – Propuesta de estructura revisada".
 *
 * Es ADITIVA: solo agrega columnas/tablas y convierte los estados antiguos
 * a los nuevos. No elimina tablas, columnas ni registros.
 */
return new class extends Migration
{
    public function up(): void
    {
        $hours = (int) config('cistep.payment_hours', 24);

        // ---- users -------------------------------------------------------
        if (! Schema::hasColumn('users', 'phone')) {
            Schema::table('users', fn (Blueprint $t) => $t->string('phone', 30)->nullable());
        }

        // ---- resources: tarifa y horario de atención (configurables) ------
        Schema::table('resources', function (Blueprint $t) {
            if (! Schema::hasColumn('resources', 'hourly_rate')) {
                $t->decimal('hourly_rate', 10, 2)->default(0); // 0 = gratuito
            }
            if (! Schema::hasColumn('resources', 'opening_time')) {
                $t->string('opening_time', 5)->default('08:00');
            }
            if (! Schema::hasColumn('resources', 'closing_time')) {
                $t->string('closing_time', 5)->default('20:00');
            }
            if (! Schema::hasColumn('resources', 'open_days')) {
                $t->string('open_days', 20)->default('1,2,3,4,5,6'); // 0=dom ... 6=sáb
            }
        });

        // ---- reservations: monto, plazos, grupo recurrente, cancelación ---
        Schema::table('reservations', function (Blueprint $t) {
            if (! Schema::hasColumn('reservations', 'amount')) {
                $t->decimal('amount', 10, 2)->default(0);
            }
            if (! Schema::hasColumn('reservations', 'review_deadline')) {
                $t->timestamp('review_deadline')->nullable();
            }
            if (! Schema::hasColumn('reservations', 'payment_deadline')) {
                $t->timestamp('payment_deadline')->nullable();
            }
            if (! Schema::hasColumn('reservations', 'recurrence_group_id')) {
                $t->string('recurrence_group_id', 40)->nullable()->index();
            }
            if (! Schema::hasColumn('reservations', 'cancelled_by')) {
                $t->unsignedBigInteger('cancelled_by')->nullable();
            }
            if (! Schema::hasColumn('reservations', 'cancelled_at')) {
                $t->timestamp('cancelled_at')->nullable();
            }
            if (! Schema::hasColumn('reservations', 'cancel_reason')) {
                $t->text('cancel_reason')->nullable();
            }
        });

        // ---- payments: nota de revisión -----------------------------------
        if (! Schema::hasColumn('payments', 'review_note')) {
            Schema::table('payments', fn (Blueprint $t) => $t->text('review_note')->nullable());
        }

        // ---- tablas nuevas -------------------------------------------------
        if (! Schema::hasTable('laboratory_technicians')) {
            Schema::create('laboratory_technicians', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->foreignId('resource_id')->constrained('resources')->cascadeOnDelete();
                $t->timestamps();
                $t->unique(['user_id', 'resource_id']);
            });
        }

        if (! Schema::hasTable('resource_blocks')) {
            Schema::create('resource_blocks', function (Blueprint $t) {
                $t->id();
                $t->foreignId('resource_id')->constrained('resources')->cascadeOnDelete();
                $t->date('block_date');
                $t->string('start_time', 5);
                $t->string('end_time', 5);
                $t->string('type')->default('bloqueo'); // mantenimiento | bloqueo
                $t->text('reason')->nullable();
                $t->unsignedBigInteger('created_by')->nullable();
                $t->timestamps();
                $t->index(['resource_id', 'block_date']);
            });
        }

        if (! Schema::hasTable('payment_receipts')) {
            Schema::create('payment_receipts', function (Blueprint $t) {
                $t->id();
                $t->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
                $t->string('path');
                $t->string('status')->default('en_revision'); // en_revision|validado|observado|rechazado
                $t->unsignedBigInteger('reviewed_by')->nullable();
                $t->timestamp('reviewed_at')->nullable();
                $t->text('review_note')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('refunds')) {
            Schema::create('refunds', function (Blueprint $t) {
                $t->id();
                $t->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
                $t->decimal('amount', 10, 2);
                $t->text('reason');
                $t->unsignedBigInteger('authorized_by')->nullable();
                $t->timestamp('authorized_at')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('user_id')->nullable();
                $t->string('action', 60);
                $t->text('description');
                $t->string('subject_type')->nullable();
                $t->unsignedBigInteger('subject_id')->nullable();
                $t->timestamps();
                $t->index('action');
            });
        }

        // ---- conversión de estados antiguos a los nuevos -------------------
        // Pagos: pendiente/pagado/observado -> sin_comprobante/en_revision/validado/observado
        DB::table('payments')->where('status', 'pagado')->update(['status' => 'validado']);
        DB::table('payments')->where('status', 'pendiente')->whereNull('comprobante_path')
            ->update(['status' => 'sin_comprobante']);
        DB::table('payments')->where('status', 'pendiente')->whereNotNull('comprobante_path')
            ->update(['status' => 'en_revision']);

        // Historial de comprobantes: un registro por cada comprobante ya cargado.
        foreach (DB::table('payments')->whereNotNull('comprobante_path')->get() as $p) {
            $exists = DB::table('payment_receipts')->where('payment_id', $p->id)->exists();
            if (! $exists) {
                DB::table('payment_receipts')->insert([
                    'payment_id' => $p->id,
                    'path' => $p->comprobante_path,
                    'status' => in_array($p->status, ['validado', 'observado', 'rechazado']) ? $p->status : 'en_revision',
                    'reviewed_by' => $p->validated_by,
                    'reviewed_at' => $p->validated_at,
                    'created_at' => $p->created_at,
                    'updated_at' => $p->updated_at,
                ]);
            }
        }

        // Monto guardado en la reserva.
        foreach (DB::table('payments')->get() as $p) {
            DB::table('reservations')->where('id', $p->reservation_id)->update(['amount' => $p->amount]);
        }

        // Reservas: pagada -> confirmada; aprobada -> según tenga o no pago pendiente.
        DB::table('reservations')->where('status', 'pagada')->update(['status' => 'confirmada']);

        foreach (DB::table('reservations')->where('status', 'aprobada')->get() as $r) {
            $payment = DB::table('payments')->where('reservation_id', $r->id)->first();

            if ($payment && $payment->status !== 'validado') {
                DB::table('reservations')->where('id', $r->id)->update([
                    'status' => 'aprobada_pago_pendiente',
                    'payment_deadline' => now()->addHours($hours),
                ]);
            } else {
                // Con pago validado o sin pago (recurso gratuito): queda confirmada.
                DB::table('reservations')->where('id', $r->id)->update(['status' => 'confirmada']);
            }
        }

        // Plazo de revisión para solicitudes que siguen pendientes.
        DB::table('reservations')->where('status', 'pendiente')->whereNull('review_deadline')
            ->update(['review_deadline' => now()->addHours((int) config('cistep.review_hours', 48))]);

        // Compatibilidad: los técnicos existentes quedan asignados a los recursos
        // existentes para no perder acceso; el administrador puede ajustarlo luego.
        $techs = DB::table('users')->where('role', 'tecnico')->pluck('id');
        $resources = DB::table('resources')->pluck('id');
        foreach ($techs as $tid) {
            foreach ($resources as $rid) {
                $already = DB::table('laboratory_technicians')
                    ->where('user_id', $tid)->where('resource_id', $rid)->exists();
                if (! $already) {
                    DB::table('laboratory_technicians')->insert([
                        'user_id' => $tid, 'resource_id' => $rid,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        // Migración deliberadamente no destructiva: no elimina columnas ni datos.
    }
};
