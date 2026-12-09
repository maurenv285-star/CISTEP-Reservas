@extends('layouts.app')

@section('content')
@php use App\Support\Cistep; @endphp

<div class="page-head"><div><h3>Panel del gerente</h3><p>Pagos, devoluciones, ocupación e ingresos.</p></div></div>

<div class="row g-3 mb-3">
    @foreach([
        ['Comprobantes por revisar', $pagosPorRevisar, 'inbox', '/pagos?estado=' . Cistep::EN_REVISION],
        ['Ingresos validados', 'Bs. ' . number_format($totalRecaudado, 2), 'cash-coin', '/pagos?estado=' . Cistep::VALIDADO],
        ['Reservas', $totalReservas, 'calendar-check', '/reservas'],
        ['Recursos disponibles', $recursosDisponibles, 'box-seam', '/recursos?estado=disponible'],
        ['En mantenimiento', $recursosMantenimiento, 'tools', '/recursos?estado=mantenimiento'],
    ] as [$label, $value, $icon, $url])
        <div class="col-6 col-xl">
            @include('partials.dashboard-card', compact('label', 'value', 'icon', 'url'))
        </div>
    @endforeach
</div>

<div class="actions mb-3">
    <a href="/pagos" class="btn btn-navy"><i class="bi bi-credit-card"></i> Pagos y comprobantes</a>
    <a href="/reportes" class="btn btn-outline-secondary"><i class="bi bi-file-earmark-text"></i> Reportes</a>
    <a href="/estadisticas" class="btn btn-outline-secondary"><i class="bi bi-bar-chart"></i> Estadísticas</a>
</div>

<div class="table-container">
    <h5 class="fw-bold mb-3" style="color:#1B3A57;">Recursos más solicitados</h5>
    <table class="table table-hover align-middle">
        <thead><tr><th>Recurso</th><th class="text-end">Solicitudes</th></tr></thead>
        <tbody>
            @forelse($ocupacionPorRecurso as $recurso)
                <tr><td>{{ $recurso->name }}</td><td class="text-end">{{ $recurso->bookings_count }}</td></tr>
            @empty
                <tr><td colspan="2" class="text-center text-muted py-3">Sin datos aún.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
