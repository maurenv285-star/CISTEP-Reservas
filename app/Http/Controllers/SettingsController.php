<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\Cistep;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Configuración general del sistema (solo administrador). */
class SettingsController extends Controller
{
    public function index()
    {
        $values = [];
        foreach (Settings::FIELDS as $key => [$configKey]) {
            $values[$key] = config($configKey);
        }

        return view('configuracion', [
            'fields' => Settings::FIELDS,
            'values' => $values,
            'system' => [
                'Laravel' => app()->version(),
                'PHP' => PHP_VERSION,
                'Zona horaria' => config('app.timezone') . ' · ahora ' . now()->format('d/m/Y H:i'),
                'Idioma' => app()->getLocale(),
                'Base de datos' => config('database.default') . ' (' . basename((string) config('database.connections.' . config('database.default') . '.database')) . ')',
                'Entorno' => config('app.env') . (config('app.debug') ? ' · depuración activa' : ''),
            ],
            'counts' => [
                'Usuarios activos' => User::where('is_active', true)->count(),
                'Usuarios desactivados' => User::where('is_active', false)->count(),
                'Técnicos' => User::where('role', 'tecnico')->count(),
                'Recursos sin técnico asignado' => \App\Models\Resource::doesntHave('technicians')->count(),
            ],
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'review_hours' => 'required|integer|between:1,720',
            'payment_hours' => 'required|integer|between:1,720',
            'cancel_min_hours' => 'required|integer|between:0,720',
            'pending_holds_slot' => 'nullable|boolean',
            'opening' => 'required|date_format:H:i',
            'closing' => 'required|date_format:H:i|after:opening',
            'country_code' => 'required|digits_between:1,4',
            'payment_instructions' => 'nullable|string|max:1500',
            'payment_demo_mode' => 'nullable|boolean',
        ], [
            'closing.after' => 'La hora de cierre debe ser posterior a la de apertura.',
            'country_code.digits_between' => 'El código de país debe tener solo números (ej.: 591).',
        ]);

        $data['pending_holds_slot'] = $request->boolean('pending_holds_slot') ? '1' : '0';
        $data['payment_demo_mode'] = $request->boolean('payment_demo_mode') ? '1' : '0';

        DB::transaction(function () use ($data) {
            foreach (array_keys(Settings::FIELDS) as $key) {
                Settings::set($key, isset($data[$key]) ? (string) $data[$key] : null);
            }
        });

        ActivityLog::record('configuracion.actualizada', 'Actualizó la configuración general del sistema.');

        return back()->with('success', 'Configuración guardada.');
    }
}
