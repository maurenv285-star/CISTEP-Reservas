@extends('layouts.app')

@section('content')
@php use App\Support\Cistep; @endphp

<div class="page-head"><div><h3>Bienvenido</h3><p>Consulta disponibilidad, reserva uno o varios recursos en una sola solicitud y gestiona tus pagos.</p></div></div>

@if($pagosPendientes > 0)
    <div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle"></i>
        Tienes <strong>{{ $pagosPendientes }}</strong> pago(s) pendiente(s).
        <a href="/pagos?estado=pendientes">Ver pagos pendientes</a>.
    </div>
@endif

<div class="row g-3 mb-3">
    @foreach([['Reservar recursos', 'calendar-plus', '/reservas#form_reserva', 'Mis reservas'], ['Ver recursos', 'box-seam', '/recursos', 'Fotos y tarifas'], ['Calendario', 'calendar-week', '/calendario', 'Disponibilidad'], ['Mis pagos', 'credit-card', '/pagos', 'Comprobantes']] as [$label, $icon, $url, $hint])
        <div class="col-6 col-xl-3">
            @include('partials.dashboard-card', compact('label', 'icon', 'url', 'hint'))
        </div>
    @endforeach
</div>

<div class="table-container">
    <h5 class="fw-bold mb-3" style="color:#1B3A57;">Mis últimas reservas</h5>
    <table class="table table-hover align-middle">
        <thead><tr><th>Recursos</th><th>Fecha</th><th>Estado</th></tr></thead>
        <tbody>
            @forelse($misReservas as $reserva)
                @php $list = $reserva->allResources(); @endphp
                <tr>
                    <td>{{ $list->pluck('name')->implode(', ') }}</td>
                    <td>{{ \Carbon\Carbon::parse(substr((string) $reserva->reservation_date, 0, 10))->format('d/m/Y') }}</td>
                    <td><span class="badge-soft {{ Cistep::reservationSoft($reserva->status) }}">{{ Cistep::reservationLabel($reserva->status) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="3" class="text-center text-muted py-3">Aún no tienes reservas.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
