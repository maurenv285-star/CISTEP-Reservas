@extends('layouts.app')

@section('content')
@php use App\Support\Cistep; @endphp

<div class="page-head"><div><h3>Panel del técnico</h3><p>Solicitudes de tus recursos, calendario operativo y fotos.</p></div></div>

@if($totalRecursos === 0)
    <div class="alert alert-warning">Aún no tienes recursos asignados. Registra uno en <a href="/recursos">Recursos</a> o pide que te asignen los que te corresponden.</div>
@endif

<div class="row g-3 mb-3">
    @foreach([
        ['Mis recursos', $totalRecursos, 'box-seam', '/recursos?asignados=1'],
        ['Por revisar', $pendientes, 'inbox', '/reservas?estado=' . Cistep::PENDIENTE],
        ['Esperando pago', $esperandoPago, 'hourglass-split', '/reservas?estado=' . Cistep::APROBADA_PAGO],
        ['Confirmadas', $confirmadas, 'check2-circle', '/reservas?estado=' . Cistep::CONFIRMADA],
    ] as [$label, $value, $icon, $url])
        <div class="col-6 col-xl-3">
            @include('partials.dashboard-card', compact('label', 'value', 'icon', 'url'))
        </div>
    @endforeach
</div>

<div class="actions mb-3">
    <a href="/reservas" class="btn btn-navy"><i class="bi bi-inboxes"></i> Revisar solicitudes</a>
    <a href="/recursos" class="btn btn-outline-secondary"><i class="bi bi-images"></i> Recursos</a>
    <a href="/calendario" class="btn btn-outline-secondary"><i class="bi bi-calendar-week"></i> Calendario y bloqueos</a>
</div>

<div class="table-container">
    <h5 class="fw-bold mb-3" style="color:#1B3A57;">Próximas solicitudes por revisar</h5>
    <div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead><tr><th>Solicitante</th><th>Recursos</th><th>Fecha y horario</th><th>Estado</th></tr></thead>
        <tbody>
            @forelse($porRevisar as $reserva)
                @php $list = $reserva->allResources(); @endphp
                <tr>
                    <td>{{ $reserva->user->name }}</td>
                    <td>{{ $list->first()?->name }}@if($list->count() > 1) <span class="badge-soft muted">+{{ $list->count() - 1 }}</span>@endif</td>
                    <td class="text-nowrap">{{ \Carbon\Carbon::parse(substr((string) $reserva->reservation_date, 0, 10))->format('d/m/Y') }} · {{ substr($reserva->start_time,0,5) }}–{{ substr($reserva->end_time,0,5) }}</td>
                    <td><span class="badge-soft {{ Cistep::reservationSoft($reserva->status) }}">{{ Cistep::reservationLabel($reserva->status) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-3">No hay solicitudes pendientes.</td></tr>
            @endforelse
        </tbody>
    </table>
    </div>
</div>
@endsection
