@extends('layouts.app')

@section('content')

<div class="page-head"><div><h3>Registro de actividad</h3><p>Quién hizo qué y cuándo.</p></div></div>

<div class="panel mb-3 py-3">
    <form method="GET" action="/actividad" class="row g-3 align-items-end">
        <div class="col-md-6">
            <label class="form-label fw-bold small">Tipo de acción</label>
            <select name="accion" class="form-select">
                <option value="">Todas</option>
                @foreach(['reserva' => 'Reservas', 'pago' => 'Pagos y devoluciones', 'recurso' => 'Recursos y tarifas', 'usuario' => 'Usuarios', 'configuracion' => 'Configuración', 'bloqueo' => 'Bloqueos'] as $v => $l)
                    <option value="{{ $v }}" @selected(request('accion') === $v)>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3"><button class="btn btn-navy w-100">Filtrar</button></div>
    </form>
</div>

<div class="table-container">
    <div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead>
            <tr><th>Fecha y hora</th><th>Responsable</th><th>Acción</th><th>Detalle</th></tr>
        </thead>
        <tbody>
            @forelse($logs as $log)
                <tr>
                    <td class="text-nowrap">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $log->user->name ?? 'Sistema' }}</td>
                    <td><span class="badge bg-secondary">{{ $log->action }}</span></td>
                    <td>{{ $log->description }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted">Aún no hay actividad registrada.</td></tr>
            @endforelse
        </tbody>
    </table>
    </div>
    {{ $logs->links() }}
</div>

@endsection
