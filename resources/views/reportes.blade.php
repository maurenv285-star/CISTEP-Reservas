@extends('layouts.app')

@section('content')

@php use App\Support\Cistep; @endphp

<div class="page-head">
    <h3>{{ $operativo ? 'Reportes operativos' : 'Reportes' }}</h3>
    <div class="d-flex gap-2 no-print">
        <a href="/reportes/exportar?{{ http_build_query(request()->query()) }}" class="btn btn-outline-success btn-sm">
            <i class="bi bi-file-earmark-excel"></i> Exportar a Excel (CSV)
        </a>
        <button type="button" onclick="window.print()" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-file-earmark-pdf"></i> Imprimir / Guardar PDF
        </button>
    </div>
</div>

<p class="text-muted">
    Periodo: <strong>{{ $from->format('d/m/Y') }}</strong> al <strong>{{ $to->format('d/m/Y') }}</strong>
    · se cuentan las reservas cuya fecha cae en el periodo.
</p>

<div class="panel mb-3 py-3 no-print">
    <form method="GET" action="/reportes" class="row g-3 align-items-end" id="frmReporte">
        <div class="col-md-2">
            <label class="form-label fw-bold small">Periodo</label>
            <select name="periodo" id="periodo" class="form-select">
                @foreach(['dia' => 'Día', 'mes' => 'Mes', 'anio' => 'Año', 'rango' => 'Intervalo de fechas'] as $v => $l)
                    <option value="{{ $v }}" @selected($periodo === $v)>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 per per-dia">
            <label class="form-label fw-bold small">Día</label>
            <input type="date" name="fecha" class="form-control" value="{{ request('fecha', $from->toDateString()) }}">
        </div>
        <div class="col-md-2 per per-mes">
            <label class="form-label fw-bold small">Mes</label>
            <input type="month" name="mes" class="form-control" value="{{ request('mes', $from->format('Y-m')) }}">
        </div>
        <div class="col-md-2 per per-anio">
            <label class="form-label fw-bold small">Año</label>
            <input type="number" name="anio" min="2000" max="2100" class="form-control" value="{{ request('anio', $from->year) }}">
        </div>
        <div class="col-md-2 per per-rango">
            <label class="form-label fw-bold small">Desde</label>
            <input type="date" name="desde" class="form-control" value="{{ request('desde', $from->toDateString()) }}">
        </div>
        <div class="col-md-2 per per-rango">
            <label class="form-label fw-bold small">Hasta</label>
            <input type="date" name="hasta" class="form-control" value="{{ request('hasta', $to->toDateString()) }}">
        </div>
        <div class="col-md-2">
            <label class="form-label fw-bold small">Recurso</label>
            <select name="recurso" class="form-select">
                <option value="">Todos</option>
                @foreach($resources as $r)
                    <option value="{{ $r->id }}" @selected(request('recurso') == $r->id)>{{ $r->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label fw-bold small">Estado de la reserva</label>
            <select name="estado" class="form-select">
                <option value="">Todos</option>
                @foreach(Cistep::RESERVATION_STATUSES as $estado => [$label])
                    <option value="{{ $estado }}" @selected(request('estado') === $estado)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-navy w-100">Filtrar</button>
        </div>
    </form>
</div>

<div class="row g-3 mb-4">
    @foreach([['Total de reservas', $resumen['total'], 'dark'], ['Aprobadas', $resumen['aprobadas'], 'success'], ['Rechazadas', $resumen['rechazadas'], 'danger'], ['Canceladas', $resumen['canceladas'], 'secondary']] as [$t, $n, $c])
        <div class="col-6 col-md-3">
            <div class="dashboard-card p-3 text-center">
                <h3 class="fw-bold mb-0 text-{{ $c }}">{{ $n }}</h3>
                <span class="text-muted small">{{ $t }}</span>
            </div>
        </div>
    @endforeach
</div>

@if($finanzas)
<div class="row g-3 mb-4">
    @foreach([['Pagos pendientes', $finanzas['pendientes'], 'warning', false], ['Pagos validados', $finanzas['validados'], 'success', false], ['Pagos rechazados', $finanzas['rechazados'], 'danger', false]] as [$t, $n, $c])
        <div class="col-6 col-md-4">
            <div class="dashboard-card p-3 text-center">
                <h3 class="fw-bold mb-0 text-{{ $c }}">{{ $n }}</h3>
                <span class="text-muted small">{{ $t }}</span>
            </div>
        </div>
    @endforeach
</div>
<div class="table-container mb-4">
    <h5 class="fw-bold mb-3" style="color:#1B3A57;">Resumen financiero</h5>
    <table class="table table-sm mb-1">
        <tbody>
            <tr><td>Ingresos registrados <small class="text-muted">(importes generados al aprobar; aún no son dinero recibido)</small></td><td class="text-end">Bs. {{ number_format($finanzas['registrado'], 2) }}</td></tr>
            <tr><td><strong>Total efectivamente recaudado</strong> <small class="text-muted">(solo pagos validados)</small></td><td class="text-end fw-bold">Bs. {{ number_format($finanzas['recaudado'], 2) }}</td></tr>
            <tr><td>Devoluciones realizadas</td><td class="text-end">− Bs. {{ number_format($finanzas['devuelto'], 2) }}</td></tr>
            <tr class="table-light"><td><strong>Recaudación neta</strong></td><td class="text-end fw-bold">Bs. {{ number_format($finanzas['neta'], 2) }}</td></tr>
        </tbody>
    </table>
</div>
@endif

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="dashboard-card p-3 text-center">
            <h3 class="fw-bold mb-0">{{ number_format($horas, 1) }} h</h3>
            <span class="text-muted small">Horas reservadas (confirmadas y completadas)</span>
        </div>
    </div>
    <div class="col-md-8">
        <div class="panel py-2">
            <div class="small text-muted mb-1">Por estado</div>
            @forelse($porEstado as $st => $n)
                <span class="badge-soft {{ Cistep::reservationSoft($st) }} me-1">{{ Cistep::reservationLabel($st) }}: {{ $n }}</span>
            @empty
                <span class="text-muted small">Sin datos</span>
            @endforelse
        </div>
    </div>
</div>

<script>
    (function () {
        const sel = document.getElementById('periodo');
        function sync() {
            document.querySelectorAll('.per').forEach(el => el.style.display = el.classList.contains('per-' + sel.value) ? '' : 'none');
        }
        sel.addEventListener('change', sync); sync();
    })();
</script>

<div class="table-container mb-4">
    <h5 class="fw-bold mb-3" style="color:#1B3A57;">Historial de solicitudes ({{ $reservations->count() }})</h4>
    <div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead>
            <tr>
                <th>Usuario</th><th>Recursos</th><th>Fecha</th><th>Horario</th><th>Horas</th>
                @unless($operativo)<th>Monto</th>@endunless
                <th>Reserva</th>
                @unless($operativo)<th>Pago</th>@endunless
            </tr>
        </thead>
        <tbody>
            @forelse($reservations as $reserva)
                <tr>
                    <td>{{ $reserva->user->name ?? '—' }}</td>
                    <td>{{ $reserva->resourceNames(', ') }}</td>
                    <td>{{ \Carbon\Carbon::parse($reserva->reservation_date)->format('d/m/Y') }}</td>
                    <td>{{ substr($reserva->start_time,0,5) }} - {{ substr($reserva->end_time,0,5) }}</td>
                    <td>{{ number_format($reserva->durationHours(), 2) }}</td>
                    @unless($operativo)
                        <td>{{ (float) $reserva->amount > 0 ? 'Bs. ' . number_format($reserva->amount, 2) : 'Gratuito' }}</td>
                    @endunless
                    <td><span class="badge-soft {{ Cistep::reservationSoft($reserva->status) }}">{{ Cistep::reservationLabel($reserva->status) }}</span></td>
                    @unless($operativo)
                        @php $ps = $reserva->payment_status; @endphp
                        <td><span class="badge-soft {{ Cistep::paymentSoft($ps) }}">{{ Cistep::paymentLabel($ps) }}</span></td>
                    @endunless
                </tr>
            @empty
                <tr><td colspan="{{ $operativo ? 6 : 8 }}" class="text-center text-muted">No hay reservas con esos filtros.</td></tr>
            @endforelse
        </tbody>
    </table>
    </div>
</div>

@unless($operativo)
<div class="row g-4">
    <div class="col-lg-4">
        <div class="table-container">
            <h5 class="fw-bold mb-3" style="color:#1B3A57;">Ingresos por recurso</h5>
            <table class="table table-sm">
                <tbody>
                    @forelse($ingresos as $nombre => $total)
                        <tr><td>{{ $nombre }}</td><td class="text-end fw-bold">Bs. {{ number_format($total, 2) }}</td></tr>
                    @empty
                        <tr><td class="text-muted text-center">Sin pagos validados.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <small class="text-muted">Solo pagos validados en el periodo.</small>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="table-container">
            <h5 class="fw-bold mb-3" style="color:#1B3A57;">Comprobantes revisados</h5>
            @forelse($revisados as $p)
                <div class="small border-bottom py-1">
                    {{ $p->voucher_code }} · <span class="badge-soft {{ Cistep::paymentSoft($p->status) }}">{{ Cistep::paymentLabel($p->status) }}</span>
                    <br><span class="text-muted">{{ optional($p->validatedBy)->name }} · {{ optional($p->validated_at)->format('d/m/Y H:i') }}</span>
                </div>
            @empty
                <p class="small text-muted mb-0">Aún no hay comprobantes revisados.</p>
            @endforelse
        </div>
    </div>
    <div class="col-lg-4">
        <div class="table-container">
            <h5 class="fw-bold mb-3" style="color:#1B3A57;">Devoluciones</h5>
            @forelse($devoluciones as $d)
                <div class="small border-bottom py-1">
                    Bs. {{ number_format($d->amount, 2) }} · {{ $d->payment->voucher_code ?? '' }}
                    <br><span class="text-muted">{{ $d->reason }} · {{ optional($d->authorizer)->name }} · {{ optional($d->authorized_at)->format('d/m/Y') }}</span>
                </div>
            @empty
                <p class="small text-muted mb-0">No hay devoluciones registradas.</p>
            @endforelse
        </div>
    </div>
</div>
@endunless

@endsection
