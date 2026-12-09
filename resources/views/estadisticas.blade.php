@extends('layouts.app')

@section('content')

@php use App\Support\Cistep; @endphp

<div class="page-head"><div><h3>Estadísticas</h3><p>Ocupación, ingresos y estado de reservas y pagos.</p></div></div>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="dashboard-card p-3 text-center">
            <i class="bi bi-calendar-check-fill mb-3" style="font-size:45px; color:#1B3A57;"></i>
            <h1 class="fw-bold">{{ $totalReservas }}</h1>
            <p class="text-muted mb-0">Reservas Totales</p>
        </div>
    </div>
    <div class="col-md-3">
        <div class="dashboard-card p-3 text-center">
            <i class="bi bi-box-seam-fill mb-3" style="font-size:45px; color:#C19A6B;"></i>
            <h1 class="fw-bold">{{ $recursosDisponibles }}</h1>
            <p class="text-muted mb-0">Recursos Disponibles</p>
        </div>
    </div>
    <div class="col-md-3">
        <div class="dashboard-card p-3 text-center">
            <i class="bi bi-person-badge-fill mb-3" style="font-size:45px; color:#A67C52;"></i>
            <h1 class="fw-bold">{{ $totalUsuariosExternos }}</h1>
            <p class="text-muted mb-0">Usuarios Externos</p>
        </div>
    </div>
    <div class="col-md-3">
        <div class="dashboard-card p-3 text-center">
            <i class="bi bi-cash-coin mb-3" style="font-size:45px; color:#198754;"></i>
            <h1 class="fw-bold">Bs. {{ number_format($totalRecaudado, 2) }}</h1>
            <p class="text-muted mb-0">Total recaudado (validado)</p>
            @if($totalDevuelto > 0)<small class="text-muted">Devuelto: Bs. {{ number_format($totalDevuelto, 2) }}</small>@endif
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-4">
        <div class="table-container h-100">
            <h5 class="fw-bold mb-3" style="color:#1B3A57;">Reservas por estado</h5>
            <table class="table table-sm align-middle mb-0">
                <tbody>
                    @foreach(Cistep::RESERVATION_STATUSES as $st => [$label, $badge])
                        <tr>
                            <td><span class="badge-soft {{ \App\Support\Cistep::soft($badge) }}">{{ $label }}</span></td>
                            <td class="text-end fw-bold">{{ $porEstado[$st] ?? 0 }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <h6 class="fw-bold mt-3" style="color:#1B3A57;">Pagos por estado</h6>
            <table class="table table-sm align-middle mb-0">
                <tbody>
                    @foreach(Cistep::PAYMENT_STATUSES as $st => [$label, $badge])
                        @continue($st === 'no_aplica')
                        <tr>
                            <td><span class="badge-soft {{ \App\Support\Cistep::soft($badge) }}">{{ $label }}</span></td>
                            <td class="text-end fw-bold">{{ $pagosPorEstado[$st] ?? 0 }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="table-container h-100">
            <h5 class="fw-bold mb-3" style="color:#1B3A57;">Horas reservadas por semana</h5>
            <table class="table table-sm mb-3"><tbody>
                @foreach($porSemana as $semana => $h)
                    <tr><td>{{ $semana }}</td><td class="text-end fw-bold">{{ $h }} h</td></tr>
                @endforeach
            </tbody></table>
            <h5 class="fw-bold mb-3" style="color:#1B3A57;">Horas reservadas por mes</h5>
            <table class="table table-sm mb-0"><tbody>
                @foreach($porMes as $mes => $h)
                    <tr><td class="text-capitalize">{{ $mes }}</td><td class="text-end fw-bold">{{ $h }} h</td></tr>
                @endforeach
            </tbody></table>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="table-container h-100">
            <h5 class="fw-bold mb-3" style="color:#1B3A57;">Ingresos</h5>
            <h6 class="small text-muted">Por recurso</h6>
            <table class="table table-sm mb-3"><tbody>
                @forelse($ingresosPorRecurso as $nombre => $total)
                    <tr><td>{{ $nombre }}</td><td class="text-end fw-bold">Bs. {{ number_format($total, 2) }}</td></tr>
                @empty
                    <tr><td class="text-muted">Sin pagos validados.</td></tr>
                @endforelse
            </tbody></table>
            <h6 class="small text-muted">Por mes</h6>
            <table class="table table-sm mb-0"><tbody>
                @forelse($ingresosPorMes as $mes => $total)
                    <tr><td>{{ $mes }}</td><td class="text-end fw-bold">Bs. {{ number_format($total, 2) }}</td></tr>
                @empty
                    <tr><td class="text-muted">Sin pagos validados.</td></tr>
                @endforelse
            </tbody></table>
        </div>
    </div>
</div>

<div class="table-container">
    <h5 class="fw-bold mb-1" style="color:#1B3A57;">Nivel de ocupación (últimos 30 días)</h5>
    <p class="small text-muted">Horas confirmadas o completadas frente a las horas de atención del recurso.</p>
    @forelse($ocupacion as $o)
        <div class="mb-2">
            <div class="d-flex justify-content-between small">
                <span>{{ $o['name'] }}</span><span>{{ $o['horas'] }} h · {{ $o['porcentaje'] }}%</span>
            </div>
            <div class="progress" style="height:10px;">
                <div class="progress-bar" role="progressbar" style="width: {{ $o['porcentaje'] }}%; background:#1B3A57;"></div>
            </div>
        </div>
    @empty
        <p class="text-muted mb-0">Sin recursos registrados.</p>
    @endforelse
</div>

@endsection
