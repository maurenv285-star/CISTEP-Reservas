@extends('layouts.app')

@section('content')

@php
    use App\Support\Cistep;
    use Carbon\Carbon;
    $rol = session('rol');
    $q = fn (array $extra = []) => http_build_query(array_filter(array_merge(request()->except(['page']), $extra), fn ($v) => $v !== null && $v !== ''));
    $paso = ['dia' => '1 day', 'semana' => '1 week', 'mes' => '1 month', 'agenda' => '30 days'][$vista];
    $prev = $fecha->copy()->sub($paso)->toDateString();
    $next = $fecha->copy()->add($paso)->toDateString();
    $porDia = $events->groupBy('date');
    $leyenda = [
        Cistep::PENDIENTE => 'Pendiente', Cistep::APROBADA_PAGO => 'Aprobada, pago pendiente',
        Cistep::CONFIRMADA => 'Confirmada', Cistep::COMPLETADA => 'Completada',
        'mantenimiento' => 'Mantenimiento', 'bloqueo' => 'Bloqueado',
    ];
    $titulo = match($vista) {
        'dia' => $fecha->translatedFormat('l d \d\e F Y'),
        'semana' => $desde->translatedFormat('d M') . ' – ' . $hasta->translatedFormat('d M Y'),
        'mes' => $fecha->translatedFormat('F Y'),
        default => 'Próximos 30 días desde ' . $fecha->format('d/m/Y'),
    };
@endphp

<style>
    .cal-chip { display:block; border-radius:6px; padding:2px 6px; margin-bottom:3px; font-size:.72rem; color:#fff; line-height:1.25; }
    .cal-chip.dark-text { color:#212529; }
    .cal-cell { min-height:105px; vertical-align:top; background:#fff; }
    .cal-cell.out { background:#f4f5f7; opacity:.7; }
    .cal-cell.today { outline:2px solid #C19A6B; outline-offset:-2px; }
    .cal-dot { display:inline-block; width:12px; height:12px; border-radius:3px; margin-right:4px; vertical-align:middle; }
    .day-grid td, .day-grid th { font-size:.8rem; }
</style>

<div class="page-head">
    <div><h3>Calendario</h3><p>Disponibilidad, reservas{{ $rol === 'tecnico' ? ', mantenimientos y bloqueos' : '' }} por recurso.</p></div>
</div>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

{{-- Filtros --}}
<div class="panel mb-3 py-2">
    <form method="GET" action="/calendario" class="row g-2 align-items-end">
        <input type="hidden" name="vista" value="{{ $vista }}">
        <input type="hidden" name="fecha" value="{{ $fecha->toDateString() }}">

        <div class="col-md-3">
            <label class="form-label small fw-bold mb-1">Laboratorio / recurso</label>
            <select name="recurso" class="form-select form-select-sm">
                <option value="">Todos</option>
                @foreach($allResources as $r)
                    <option value="{{ $r->id }}" @selected(request('recurso') == $r->id)>{{ $r->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-bold mb-1">Tipo</label>
            <select name="tipo" class="form-select form-select-sm">
                <option value="">Todos</option>
                @foreach(['laboratorio' => 'Laboratorio', 'sala' => 'Sala', 'equipo' => 'Equipo'] as $v => $l)
                    <option value="{{ $v }}" @selected(request('tipo') === $v)>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-bold mb-1">Estado</label>
            <select name="estado" class="form-select form-select-sm">
                <option value="">Todos los vigentes</option>
                @foreach($leyenda as $v => $l)
                    <option value="{{ $v }}" @selected(request('estado') === $v)>{{ $l }}</option>
                @endforeach
                @foreach([Cistep::CANCELADA, Cistep::RECHAZADA, Cistep::EXPIRADA] as $v)
                    <option value="{{ $v }}" @selected(request('estado') === $v)>{{ Cistep::reservationLabel($v) }}</option>
                @endforeach
            </select>
        </div>
        @if($technicians->isNotEmpty())
            <div class="col-md-2">
                <label class="form-label small fw-bold mb-1">Técnico responsable</label>
                <select name="tecnico" class="form-select form-select-sm">
                    <option value="">Todos</option>
                    @foreach($technicians as $t)
                        <option value="{{ $t->id }}" @selected(request('tecnico') == $t->id)>{{ $t->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="col-md-1">
            <label class="form-label small fw-bold mb-1">Desde</label>
            <input type="time" name="desde_hora" class="form-control form-control-sm" value="{{ request('desde_hora') }}">
        </div>
        <div class="col-md-1">
            <label class="form-label small fw-bold mb-1">Hasta</label>
            <input type="time" name="hasta_hora" class="form-control form-control-sm" value="{{ request('hasta_hora') }}">
        </div>
        <div class="col-md-1 d-flex gap-1">
            <button class="btn btn-navy btn-sm w-100">Filtrar</button>
        </div>
    </form>
</div>

{{-- Navegación de vistas --}}
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div class="btn-group">
        @foreach(['dia' => 'Día', 'semana' => 'Semana', 'mes' => 'Mes', 'agenda' => 'Agenda'] as $v => $l)
            <a href="/calendario?{{ $q(['vista' => $v]) }}" class="btn btn-sm {{ $vista === $v ? 'btn-navy' : 'btn-outline-secondary' }}">{{ $l }}</a>
        @endforeach
    </div>

    <div class="d-flex align-items-center gap-2">
        <a href="/calendario?{{ $q(['fecha' => $prev]) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-chevron-left"></i> Anterior</a>
        <strong class="text-capitalize" style="min-width:200px; text-align:center;">{{ $titulo }}</strong>
        <a href="/calendario?{{ $q(['fecha' => $next]) }}" class="btn btn-sm btn-outline-secondary">Siguiente <i class="bi bi-chevron-right"></i></a>
        <a href="/calendario?{{ $q(['fecha' => now()->toDateString()]) }}" class="btn btn-sm btn-outline-primary">Hoy</a>
    </div>
</div>

<div class="mb-3 small">
    @foreach($leyenda as $k => $l)
        <span class="me-3"><span class="cal-dot" style="background:{{ Cistep::calendarColor($k) }}"></span>{{ $l }}</span>
    @endforeach
</div>

<div class="row g-4">
<div class="{{ $rol === 'tecnico' ? 'col-xl-9' : 'col-12' }}">
<div class="table-container">

    @if($vista === 'dia')
        {{-- DÍA: horas por recurso --}}
        @php $dia = $fecha->toDateString(); $horas = range(7, 21); @endphp
        <div class="table-responsive">
        <table class="table table-bordered day-grid mb-0">
            <thead>
                <tr>
                    <th style="width:70px;">Hora</th>
                    @foreach($resources as $r)<th>{{ $r->name }}</th>@endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($horas as $h)
                    @php $ini = sprintf('%02d:00', $h); $fin = sprintf('%02d:00', $h + 1); @endphp
                    <tr>
                        <td class="text-muted">{{ $ini }}</td>
                        @foreach($resources as $r)
                            <td>
                                @foreach(($porDia[$dia] ?? collect())->where('resource_id', $r->id) as $e)
                                    @if($e['start'] < $fin && $e['end'] > $ini)
                                        <span class="cal-chip {{ in_array($e['kind'], ['pendiente']) ? 'dark-text' : '' }}" style="background:{{ $e['color'] }}" title="{{ $e['title'] }}">
                                            {{ $e['start'] }}-{{ $e['end'] }} {{ $e['label'] }}
                                        </span>
                                    @endif
                                @endforeach
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>

    @elseif($vista === 'semana')
        {{-- SEMANA: una columna por día --}}
        <div class="table-responsive">
        <table class="table table-bordered mb-0" style="table-layout:fixed; min-width:900px;">
            <thead>
                <tr>
                    @for($d = $desde->copy(); $d->lte($hasta); $d->addDay())
                        <th class="text-center text-capitalize">{{ $d->translatedFormat('D d/m') }}</th>
                    @endfor
                </tr>
            </thead>
            <tbody>
                <tr>
                    @for($d = $desde->copy(); $d->lte($hasta); $d->addDay())
                        @php $k = $d->toDateString(); @endphp
                        <td class="cal-cell {{ $d->isToday() ? 'today' : '' }}">
                            @foreach($porDia[$k] ?? [] as $e)
                                <span class="cal-chip {{ $e['kind'] === 'pendiente' ? 'dark-text' : '' }}" style="background:{{ $e['color'] }}" title="{{ $e['title'] }}">
                                    <strong>{{ $e['start'] }}-{{ $e['end'] }}</strong> {{ $e['resource'] }}<br>{{ $e['label'] }}
                                </span>
                            @endforeach
                        </td>
                    @endfor
                </tr>
            </tbody>
        </table>
        </div>

    @elseif($vista === 'mes')
        {{-- MES --}}
        <div class="table-responsive">
        <table class="table table-bordered mb-0" style="table-layout:fixed; min-width:900px;">
            <thead>
                <tr>@foreach(['Lun','Mar','Mié','Jue','Vie','Sáb','Dom'] as $n)<th class="text-center">{{ $n }}</th>@endforeach</tr>
            </thead>
            <tbody>
                @for($d = $desde->copy(); $d->lte($hasta); )
                    <tr>
                        @for($i = 0; $i < 7; $i++, $d->addDay())
                            @php $k = $d->toDateString(); $lista = $porDia[$k] ?? collect(); @endphp
                            <td class="cal-cell {{ $d->month !== $fecha->month ? 'out' : '' }} {{ $d->isToday() ? 'today' : '' }}">
                                <div class="small fw-bold mb-1">
                                    <a href="/calendario?{{ $q(['vista' => 'dia', 'fecha' => $k]) }}" class="text-decoration-none">{{ $d->day }}</a>
                                </div>
                                @foreach($lista->take(3) as $e)
                                    <span class="cal-chip {{ $e['kind'] === 'pendiente' ? 'dark-text' : '' }}" style="background:{{ $e['color'] }}" title="{{ $e['resource'] }} · {{ $e['title'] }}">
                                        {{ $e['start'] }} {{ \Illuminate\Support\Str::limit($e['resource'], 14) }}
                                    </span>
                                @endforeach
                                @if($lista->count() > 3)
                                    <a href="/calendario?{{ $q(['vista' => 'dia', 'fecha' => $k]) }}" class="small">+{{ $lista->count() - 3 }} más</a>
                                @endif
                            </td>
                        @endfor
                    </tr>
                @endfor
            </tbody>
        </table>
        </div>

    @else
        {{-- AGENDA --}}
        <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Fecha</th><th>Horario</th><th>Recurso</th><th>Detalle</th><th>Estado</th></tr>
            </thead>
            <tbody>
                @forelse($events as $e)
                    <tr>
                        <td>{{ Carbon::parse($e['date'])->translatedFormat('D d/m/Y') }}</td>
                        <td>{{ $e['start'] }} - {{ $e['end'] }}</td>
                        <td>{{ $e['resource'] }}</td>
                        <td>{{ $e['title'] }}</td>
                        <td><span class="badge-soft" style="background:{{ $e['color'] }}; color:#fff; {{ $e['kind'] === 'pendiente' ? 'color:#212529' : '' }}">{{ $e['label'] }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted">No hay reservas ni bloqueos en este periodo.</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>
    @endif

    @if($resources->isEmpty())
        <p class="text-muted mt-3 mb-0">No hay recursos que coincidan con los filtros{{ $rol === 'tecnico' ? ' (o aún no tienes laboratorios asignados)' : '' }}.</p>
    @endif
</div>
</div>

{{-- Técnico: registrar mantenimiento y bloqueos de sus laboratorios --}}
@if($rol === 'tecnico')
<div class="col-xl-3">
    <div class="table-container mb-4">
        <h5 class="fw-bold mb-3" style="color:#1B3A57;">Bloquear horario</h5>
        <form method="POST" action="/bloqueos">
            @csrf
            <div class="mb-2">
                <label class="small fw-bold">Recurso</label>
                <select name="resource_id" class="form-select form-select-sm" required>
                    @foreach($allResources as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach
                </select>
            </div>
            <div class="mb-2">
                <label class="small fw-bold">Tipo</label>
                <select name="type" class="form-select form-select-sm">
                    <option value="mantenimiento">Mantenimiento</option>
                    <option value="bloqueo">Cierre / uso interno</option>
                </select>
            </div>
            <div class="mb-2">
                <label class="small fw-bold">Fecha</label>
                <input type="date" name="block_date" class="form-control form-control-sm" min="{{ now()->toDateString() }}" required>
            </div>
            <div class="row mb-2">
                <div class="col-6"><label class="small fw-bold">Inicio</label><input type="time" name="start_time" class="form-control form-control-sm" required></div>
                <div class="col-6"><label class="small fw-bold">Fin</label><input type="time" name="end_time" class="form-control form-control-sm" required></div>
            </div>
            <div class="mb-3">
                <label class="small fw-bold">Motivo</label>
                <input type="text" name="reason" class="form-control form-control-sm" maxlength="500">
            </div>
            <button class="btn btn-navy btn-sm w-100" @disabled($allResources->isEmpty())>Bloquear horario</button>
        </form>
    </div>

    <div class="table-container">
        <h6 class="fw-bold" style="color:#1B3A57;">Bloqueos vigentes</h6>
        @forelse($manageBlocks as $b)
            <div class="border rounded p-2 mb-2 small">
                <strong>{{ $b->resource->name }}</strong><br>
                {{ $b->block_date->format('d/m/Y') }} · {{ substr($b->start_time, 0, 5) }}–{{ substr($b->end_time, 0, 5) }}<br>
                <span class="text-muted">{{ $b->type === 'mantenimiento' ? 'Mantenimiento' : 'Cierre' }}{{ $b->reason ? ': ' . $b->reason : '' }}</span>
                <form action="/bloqueos/{{ $b->id }}" method="POST" class="mt-1" data-submit-once>
                    @csrf @method('DELETE')
                    <button class="btn btn-outline-danger btn-sm py-0">Quitar</button>
                </form>
            </div>
        @empty
            <p class="small text-muted mb-0">No hay bloqueos programados.</p>
        @endforelse
    </div>
</div>
@endif
</div>

@endsection
