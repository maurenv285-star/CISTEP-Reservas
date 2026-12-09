@extends('layouts.app')

@section('content')
@php use App\Support\Cistep; @endphp

<div class="page-head"><div><h3>Panel del administrador</h3><p>Cuentas, roles, permisos y configuración del sistema. Los recursos y sus fotos los gestionan los técnicos; los pagos, el gerente.</p></div></div>

<div class="row g-3 mb-3">
    @foreach([
        ['Usuarios', $totalUsuarios, 'people', '/usuarios'],
        ['Recursos', $totalRecursos, 'box-seam', '/recursos'],
        ['Reservas', $totalReservas, 'calendar-check', '/reservas'],
        ['Reservas pendientes', $reservasPendientes, 'inbox', '/reservas?estado=' . Cistep::PENDIENTE],
    ] as [$label, $value, $icon, $url])
        <div class="col-6 col-xl-3">
            @include('partials.dashboard-card', compact('label', 'value', 'icon', 'url'))
        </div>
    @endforeach
</div>

<div class="actions mb-3">
    <a href="/usuarios" class="btn btn-navy"><i class="bi bi-person-gear"></i> Usuarios y roles</a>
    <a href="/configuracion" class="btn btn-outline-secondary"><i class="bi bi-sliders"></i> Configuración</a>
    <a href="/actividad" class="btn btn-outline-secondary"><i class="bi bi-journal-text"></i> Registro de actividad</a>
</div>

@if($recursosSinTecnico->isNotEmpty())
    <div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle"></i>
        Hay <a href="/recursos?estado=disponible&amp;sin_tecnico=1"><strong>{{ $recursosSinTecnico->count() }}</strong> recurso(s) disponible(s) sin técnico asignado</a>
        ({{ $recursosSinTecnico->pluck('name')->take(4)->implode(', ') }}{{ $recursosSinTecnico->count() > 4 ? '…' : '' }}).
        Cualquier técnico puede tomarlos al editarlos; hasta entonces nadie revisa sus solicitudes.
    </div>
@endif
@endsection
