<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Parámetros generales que edita el administrador. Se guardan en la tabla `settings`
 * y, si existen, reemplazan a los valores de config/cistep.php (que vienen del .env).
 */
class Settings
{
    /** clave => [clave en config, tipo, etiqueta, ayuda] */
    public const FIELDS = [
        'review_hours' => ['cistep.review_hours', 'int', 'Plazo para revisar una solicitud (horas)', 'Si el técnico no responde en este tiempo, la solicitud expira y libera el horario.'],
        'payment_hours' => ['cistep.payment_hours', 'int', 'Plazo para pagar una reserva aprobada (horas)', 'Pasado este plazo sin comprobante, la reserva expira.'],
        'cancel_min_hours' => ['cistep.cancel_min_hours', 'int', 'Anticipación mínima para cancelar (horas)', 'Antes del inicio; aplica al usuario externo.'],
        'pending_holds_slot' => ['cistep.pending_holds_slot', 'bool', 'Las solicitudes pendientes retienen el horario', 'Evita que dos personas pidan el mismo horario a la vez.'],
        'opening' => ['cistep.opening', 'time', 'Hora de apertura por defecto', 'Se propone al registrar un recurso nuevo.'],
        'closing' => ['cistep.closing', 'time', 'Hora de cierre por defecto', 'Se propone al registrar un recurso nuevo.'],
        'country_code' => ['cistep.country_code', 'string', 'Código de país para WhatsApp', 'Ej.: 591 para Bolivia.'],
        'payment_instructions' => ['cistep.payment_instructions', 'text', 'Instrucciones de pago', 'Texto que ve el usuario al pagar (banco, cuenta, titular…). No se inventa: si está vacío, el sistema lo avisa.'],
        'payment_demo_mode' => ['cistep.payment_demo_mode', 'bool', 'Modo de demostración del pago digital', 'Permite cargar comprobantes de prueba sin realizar transferencias.'],
    ];

    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        try {
            if (! Schema::hasTable('settings')) {
                return self::$cache = [];
            }

            return self::$cache = DB::table('settings')->pluck('value', 'key')->all();
        } catch (\Throwable $e) {
            return self::$cache = [];
        }
    }

    public static function set(string $key, ?string $value): void
    {
        DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $value, 'updated_at' => now(), 'created_at' => now()]);
        self::forget();
        self::applyToConfig();
    }

    public static function forget(): void
    {
        self::$cache = null;
    }

    public static function applyToConfig(): void
    {
        foreach (self::all() as $key => $value) {
            if (! isset(self::FIELDS[$key]) || $value === null || $value === '') {
                continue;
            }

            [$configKey, $type] = self::FIELDS[$key];
            config([$configKey => match ($type) {
                'int' => (int) $value,
                'bool' => $value === '1',
                default => $value,
            }]);
        }
    }
}
