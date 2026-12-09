<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Refund;
use App\Models\Reservation;
use App\Models\Resource;
use App\Models\User;
use App\Support\Cistep;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /** Reservas que ocupan el recurso de forma efectiva (cuentan como horas reservadas). */
    private const EFFECTIVE = [Cistep::CONFIRMADA, Cistep::COMPLETADA];

    /** Estados que cuentan como "aprobada" (el técnico ya la aprobó). */
    private const APPROVED = [Cistep::APROBADA_PAGO, Cistep::CONFIRMADA, Cistep::COMPLETADA];

    /** Convierte los filtros de periodo (día, mes, año o rango) en [desde, hasta]. */
    private function period(Request $request): array
    {
        $periodo = $request->input('periodo');
        if (! in_array($periodo, ['dia', 'mes', 'anio', 'rango'], true)) {
            $periodo = ($request->filled('desde') || $request->filled('hasta')) ? 'rango' : 'mes';
        }

        try {
            switch ($periodo) {
                case 'dia':
                    $d = Carbon::parse($request->input('fecha', today()->toDateString()));
                    [$from, $to] = [$d->copy()->startOfDay(), $d->copy()->endOfDay()];
                    break;
                case 'anio':
                    $y = (int) $request->input('anio', today()->year);
                    $d = Carbon::create(max(2000, min(2100, $y)), 1, 1);
                    [$from, $to] = [$d->copy()->startOfYear(), $d->copy()->endOfYear()];
                    break;
                case 'rango':
                    $from = $request->filled('desde') ? Carbon::parse($request->desde)->startOfDay() : Carbon::create(2000, 1, 1);
                    $to = $request->filled('hasta') ? Carbon::parse($request->hasta)->endOfDay() : Carbon::create(2100, 12, 31)->endOfDay();
                    break;
                default:
                    $d = Carbon::createFromFormat('Y-m', $request->input('mes', today()->format('Y-m')))->startOfMonth();
                    [$from, $to] = [$d->copy()->startOfMonth(), $d->copy()->endOfMonth()];
            }
        } catch (\Throwable $e) {
            $periodo = 'mes';
            [$from, $to] = [today()->startOfMonth(), today()->endOfMonth()];
        }

        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        return [$periodo, $from, $to];
    }

    private function buildReport(Request $request): array
    {
        $user = auth()->user();
        $isTech = $user->role === 'tecnico';
        [$periodo, $from, $to] = $this->period($request);

        // El técnico solo ve la información operativa de sus recursos asignados.
        $resourceScope = Resource::query()
            ->when($isTech, fn ($q) => $q->whereIn('id', $user->assignedResources()->pluck('resources.id')))
            ->orderBy('name')->get();

        $query = Reservation::with(['user', 'resource', 'resources', 'payment'])
            ->involvingResources($resourceScope->pluck('id'))
            ->whereDate('reservation_date', '>=', $from->toDateString())
            ->whereDate('reservation_date', '<=', $to->toDateString());

        if ($request->filled('estado')) {
            $query->where('status', $request->estado);
        }
        if ($request->filled('recurso')) {
            $query->involvingResources([(int) $request->recurso]);
        }

        $reservations = $query->orderByDesc('reservation_date')->orderByDesc('start_time')->get();

        $porEstado = $reservations->groupBy('status')->map->count();
        $horas = $reservations->whereIn('status', self::EFFECTIVE)->sum(fn ($r) => $r->durationHours());

        $resumen = [
            'total' => $reservations->count(),
            'aprobadas' => $reservations->whereIn('status', self::APPROVED)->count(),
            'rechazadas' => $reservations->where('status', Cistep::RECHAZADA)->count(),
            'canceladas' => $reservations->where('status', Cistep::CANCELADA)->count(),
        ];

        $finanzas = null;
        $ingresos = collect();
        $revisados = collect();
        $devoluciones = collect();

        if (! $isTech) {
            // Pagos de las reservas del periodo (un pago cubre una reserva o su grupo recurrente).
            $payments = Payment::with('reservation.resource', 'reservation.resources', 'refund')
                ->whereIn('reservation_id', $reservations->pluck('id'))
                ->get();

            $validados = $payments->where('status', Cistep::VALIDADO);
            $recaudado = (float) $validados->sum('amount');
            $devuelto = (float) $payments->sum(fn ($p) => $p->refund?->amount ?? 0);

            $finanzas = [
                'pendientes' => $payments->whereIn('status', [Cistep::SIN_COMPROBANTE, Cistep::EN_REVISION, Cistep::OBSERVADO])->count(),
                'validados' => $validados->count(),
                'rechazados' => $payments->where('status', Cistep::PAGO_RECHAZADO)->count(),
                // Registrado = importe generado por el sistema; Recaudado = solo lo validado.
                'registrado' => (float) $payments->whereNotIn('status', [Cistep::NO_APLICA])->sum('amount'),
                'recaudado' => $recaudado,
                'devuelto' => $devuelto,
                'neta' => $recaudado - $devuelto,
            ];

            // Ingreso por recurso: se reparte según el costo de cada recurso en cada reserva cubierta por el pago.
            $ingresos = collect();
            foreach ($validados as $p) {
                foreach ($p->coveredReservations() as $cr) {
                    foreach ($cr->allResources() as $res) {
                        $ingresos[$res->name] = ($ingresos[$res->name] ?? 0) + (float) ($res->pivot->amount ?? 0);
                    }
                }
            }
            $ingresos = $ingresos->sortDesc();

            $revisados = Payment::with('reservation.resource', 'reservation.resources', 'validatedBy')
                ->whereIn('status', [Cistep::VALIDADO, Cistep::OBSERVADO, Cistep::PAGO_RECHAZADO])
                ->whereIn('reservation_id', $reservations->pluck('id'))
                ->orderByDesc('validated_at')->take(15)->get();

            $devoluciones = Refund::with('payment.reservation.resource', 'payment.reservation.resources', 'authorizer')
                ->whereIn('payment_id', $payments->pluck('id'))
                ->orderByDesc('id')->take(15)->get();
        }

        return [
            'reservations' => $reservations,
            'resources' => $resourceScope,
            'porEstado' => $porEstado,
            'horas' => $horas,
            'resumen' => $resumen,
            'finanzas' => $finanzas,
            'ingresos' => $ingresos,
            'revisados' => $revisados,
            'devoluciones' => $devoluciones,
            'operativo' => $isTech,
            'periodo' => $periodo,
            'from' => $from,
            'to' => $to,
        ];
    }

    public function reportes(Request $request)
    {
        return view('reportes', $this->buildReport($request));
    }

    /** Exporta el reporte filtrado a CSV (se abre directamente en Excel). */
    public function exportar(Request $request)
    {
        $r = $this->buildReport($request);
        $operativo = $r['operativo'];
        $name = 'reporte-cistep-' . $r['from']->format('Ymd') . '-' . $r['to']->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($r, $operativo) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM UTF-8 para que Excel muestre bien los acentos
            $put = fn (array $row) => fputcsv($out, array_map(fn ($v) => $this->csvSafe($v), $row), ';');

            $put(['Reporte CISTEP']);
            $put(['Periodo', $r['from']->format('d/m/Y') . ' al ' . $r['to']->format('d/m/Y')]);
            $put(['Generado', now()->format('d/m/Y H:i'), 'por', auth()->user()->name]);
            $put([]);
            $put(['Total de reservas', $r['resumen']['total']]);
            $put(['Reservas aprobadas', $r['resumen']['aprobadas']]);
            $put(['Reservas rechazadas', $r['resumen']['rechazadas']]);
            $put(['Reservas canceladas', $r['resumen']['canceladas']]);
            $put(['Horas reservadas (confirmadas y completadas)', number_format($r['horas'], 2, '.', '')]);

            if ($r['finanzas']) {
                $f = $r['finanzas'];
                $put(['Pagos pendientes', $f['pendientes']]);
                $put(['Pagos validados', $f['validados']]);
                $put(['Pagos rechazados', $f['rechazados']]);
                $put(['Ingresos registrados (Bs.)', number_format($f['registrado'], 2, '.', '')]);
                $put(['Total efectivamente recaudado (Bs.)', number_format($f['recaudado'], 2, '.', '')]);
                $put(['Devoluciones (Bs.)', number_format($f['devuelto'], 2, '.', '')]);
                $put(['Recaudación neta (Bs.)', number_format($f['neta'], 2, '.', '')]);
            }

            $put([]);
            $head = ['Fecha', 'Inicio', 'Fin', 'Horas', 'Recurso', 'Usuario', 'Estado de la reserva'];
            if (! $operativo) {
                array_push($head, 'Monto (Bs.)', 'Estado del pago');
            }
            $put($head);

            foreach ($r['reservations'] as $x) {
                $row = [
                    Carbon::parse($x->reservation_date)->format('d/m/Y'), substr($x->start_time, 0, 5), substr($x->end_time, 0, 5),
                    number_format($x->durationHours(), 2, '.', ''), $x->resourceNames(' + '), $x->user->name ?? '', Cistep::reservationLabel($x->status),
                ];
                if (! $operativo) {
                    array_push($row, number_format((float) $x->amount, 2, '.', ''), Cistep::paymentLabel($x->payment_status));
                }
                $put($row);
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Evita que una celda con texto del usuario se interprete como fórmula en Excel. */
    private function csvSafe($value)
    {
        return is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@'], true) ? "'" . $value : $value;
    }

    public function estadisticas()
    {
        $reservations = Reservation::with(['resource', 'resources'])->get();
        $effective = $reservations->whereIn('status', self::EFFECTIVE);

        // Horas reservadas por semana (últimas 8) y por mes (últimos 6).
        $porSemana = collect(range(7, 0))->mapWithKeys(function ($i) use ($effective) {
            $ini = Carbon::today()->startOfWeek(Carbon::MONDAY)->subWeeks($i);
            $fin = $ini->copy()->endOfWeek(Carbon::SUNDAY);
            $h = $effective->filter(fn ($r) => Carbon::parse($r->reservation_date)->between($ini, $fin))
                ->sum(fn ($r) => $r->durationHours());

            return [$ini->format('d/m') . ' – ' . $fin->format('d/m') => round($h, 2)];
        });

        $porMes = collect(range(5, 0))->mapWithKeys(function ($i) use ($effective) {
            $mes = Carbon::today()->startOfMonth()->subMonths($i);
            $h = $effective->filter(fn ($r) => Carbon::parse($r->reservation_date)->isSameMonth($mes))
                ->sum(fn ($r) => $r->durationHours());

            return [$mes->translatedFormat('M Y') => round($h, 2)];
        });

        // Ocupación de cada recurso en los últimos 30 días = horas reservadas / horas de atención.
        $ini = Carbon::today()->subDays(29);
        $ocupacion = Resource::orderBy('name')->get()->map(function ($resource) use ($effective, $ini) {
            $abiertas = 0;
            for ($d = $ini->copy(); $d->lte(Carbon::today()); $d->addDay()) {
                $abiertas += $resource->isOpenOn($d) ? 1 : 0;
            }
            $horasDia = max(0, Carbon::parse($resource->opening_time)->diffInMinutes(Carbon::parse($resource->closing_time)) / 60);
            $disponibles = $abiertas * $horasDia;

            $reservadas = $effective->filter(fn ($r) => in_array($resource->id, $r->resourceIds(), true))
                ->filter(fn ($r) => Carbon::parse($r->reservation_date)->between($ini, Carbon::today()->endOfDay()))
                ->sum(fn ($r) => $r->durationHours());

            return [
                'name' => $resource->name,
                'horas' => round($reservadas, 2),
                'porcentaje' => $disponibles > 0 ? min(100, round($reservadas / $disponibles * 100, 1)) : 0,
            ];
        })->sortByDesc('porcentaje')->values();

        $validados = Payment::with('reservation.resource', 'reservation.resources')->where('status', Cistep::VALIDADO)->get();

        // Ingreso por recurso según el costo de cada recurso dentro de cada reserva pagada.
        $ingresosRecurso = collect();
        foreach ($validados as $p) {
            foreach ($p->coveredReservations() as $cr) {
                foreach ($cr->allResources() as $res) {
                    $ingresosRecurso[$res->name] = ($ingresosRecurso[$res->name] ?? 0) + (float) ($res->pivot->amount ?? 0);
                }
            }
        }

        $data = [
            'totalReservas' => $reservations->count(),
            'recursosDisponibles' => Resource::where('status', 'disponible')->count(),
            'totalUsuariosExternos' => User::where('role', 'externo')->count(),
            'totalRecaudado' => $validados->sum('amount'),
            'totalDevuelto' => Refund::sum('amount'),
            'porEstado' => $reservations->groupBy('status')->map->count(),
            'porSemana' => $porSemana,
            'porMes' => $porMes,
            'ocupacion' => $ocupacion,
            'ingresosPorRecurso' => $ingresosRecurso->sortDesc(),
            'ingresosPorMes' => $validados->groupBy(fn ($p) => optional($p->validated_at)->format('Y-m') ?? '—')
                ->map(fn ($g) => $g->sum('amount'))->sortKeysDesc()->take(6),
            'pagosPorEstado' => Payment::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ];

        return view('estadisticas', $data);
    }
}
