<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Segunda ronda de correcciones. Es ADITIVA e idempotente:
 *  - crea la tabla resource_images (fotografías de recursos);
 *  - mueve los comprobantes ya subidos del disco público al privado,
 *    conservando las mismas rutas relativas en la base de datos.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('resource_images')) {
            Schema::create('resource_images', function (Blueprint $t) {
                $t->id();
                $t->foreignId('resource_id')->constrained('resources')->cascadeOnDelete();
                $t->string('path');
                $t->string('original_name')->nullable();
                $t->string('mime', 50)->nullable();
                $t->unsignedInteger('size')->default(0);
                $t->boolean('is_cover')->default(false);
                $t->unsignedSmallInteger('sort')->default(0);
                $t->timestamps();
            });
        }

        $this->movePublicReceiptsToPrivate();
    }

    private function movePublicReceiptsToPrivate(): void
    {
        $paths = collect();

        if (Schema::hasTable('payment_receipts')) {
            $paths = $paths->merge(DB::table('payment_receipts')->whereNotNull('path')->pluck('path'));
        }
        if (Schema::hasTable('payments') && Schema::hasColumn('payments', 'comprobante_path')) {
            $paths = $paths->merge(DB::table('payments')->whereNotNull('comprobante_path')->pluck('comprobante_path'));
        }

        $public = Storage::disk('public');
        $private = Storage::disk('local');

        foreach ($paths->unique() as $path) {
            if ($public->exists($path) && ! $private->exists($path)) {
                $private->put($path, $public->get($path));
            }
            // Solo se borra la copia pública si la privada quedó guardada.
            if ($public->exists($path) && $private->exists($path)) {
                $public->delete($path);
            }
        }
    }

    public function down(): void
    {
        // Intencionalmente vacío: no se borran imágenes ni se vuelven públicos los comprobantes.
    }
};
