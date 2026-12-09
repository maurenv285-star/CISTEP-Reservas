@extends('layouts.app')

@section('content')
@php
    use App\Support\Cistep;
    $rol = session('rol');
    $statusSoft = ['disponible' => 'ok', 'mantenimiento' => 'warn', 'inactivo' => 'muted'];
@endphp

<div class="page-head">
    <div>
        <h3>{{ $canManage ? 'Recursos' : 'Recursos y laboratorios' }}</h3>
        @if($assignedOnly)
            <p>Recursos que tienes asignados. <a href="/recursos">Ver todo el catálogo</a></p>
        @elseif($withoutTechnician)
            <p>Recursos sin técnico asignado. <a href="/recursos">Ver todo el catálogo</a></p>
        @else
            <p>{{ $canManage ? 'Registra y edita tus recursos, sus tarifas, horarios y fotografías.' : 'Catálogo con fotos, tarifas y horarios de atención.' }}</p>
        @endif
    </div>
    @if($canManage)
        <button class="btn btn-custom" data-bs-toggle="modal" data-bs-target="#modalCrearRecurso"><i class="bi bi-plus-lg"></i> Nuevo recurso</button>
    @endif
</div>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<form method="GET" action="/recursos" class="panel mb-3 py-2">
    @if($assignedOnly)<input type="hidden" name="asignados" value="1">@endif
    @if($withoutTechnician)<input type="hidden" name="sin_tecnico" value="1">@endif
    <div class="row g-2 align-items-end">
        <div class="col-md-4"><label class="form-label small mb-0">Buscar</label>
            <input type="search" name="q" class="form-control form-control-sm" value="{{ request('q') }}" placeholder="Nombre del recurso"></div>
        <div class="col-md-3"><label class="form-label small mb-0">Categoría</label>
            <select name="tipo" class="form-select form-select-sm">
                <option value="">Todas</option>
                @foreach(['laboratorio' => 'Laboratorio', 'sala' => 'Sala', 'equipo' => 'Equipo'] as $v => $l)
                    <option value="{{ $v }}" @selected(request('tipo') === $v)>{{ $l }}</option>
                @endforeach
            </select></div>
        <div class="col-md-3"><label class="form-label small mb-0">Estado</label>
            <select name="estado" class="form-select form-select-sm">
                <option value="">Todos</option>
                @foreach(['disponible' => 'Disponible', 'mantenimiento' => 'Mantenimiento', 'inactivo' => 'Inactivo'] as $v => $l)
                    <option value="{{ $v }}" @selected(request('estado') === $v)>{{ $l }}</option>
                @endforeach
            </select></div>
        <div class="col-md-2 d-flex gap-1">
            <button class="btn btn-navy btn-sm flex-grow-1">Filtrar</button>
            <a href="{{ $assignedOnly ? '/recursos?asignados=1' : ($withoutTechnician ? '/recursos?sin_tecnico=1' : '/recursos') }}" class="btn btn-outline-secondary btn-sm" title="Limpiar filtros"><i class="bi bi-x-lg"></i></a>
        </div>
    </div>
</form>

<div class="row g-3">
    @forelse($resources as $resource)
        @php $puede = $canManage && in_array($resource->id, $manageableIds, true); @endphp
        <div class="col-md-6 col-xl-4">
            <div class="dashboard-card res-card">
                <a href="/recursos/{{ $resource->id }}" class="position-relative d-block">
                    <img class="cover" src="{{ $resource->coverUrl() }}" alt="Fotografía de {{ $resource->name }}" loading="lazy">
                    @if($resource->images->count() > 1)
                        <span class="badge bg-dark bg-opacity-75 position-absolute bottom-0 end-0 m-2"><i class="bi bi-images"></i> {{ $resource->images->count() }}</span>
                    @endif
                </a>
                <div class="body">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <a href="/recursos/{{ $resource->id }}" class="fw-bold text-decoration-none" style="color:#1B3A57;font-size:17px;">{{ $resource->name }}</a>
                        <span class="badge-soft {{ $statusSoft[$resource->status] ?? 'muted' }}">{{ ucfirst($resource->status) }}</span>
                    </div>
                    <div class="small text-muted">
                        {{ ucfirst($resource->type) }}@if($resource->laboratoryType) · {{ $resource->laboratoryType->name }}@endif
                        @if($resource->capacity) · <i class="bi bi-people"></i> {{ $resource->capacity }}@endif
                    </div>
                    @if($resource->location)<div class="small text-muted"><i class="bi bi-geo-alt"></i> {{ $resource->location }}</div>@endif
                    <div class="small">{{ \Illuminate\Support\Str::limit($resource->description, 90) }}</div>
                    <div class="mt-auto pt-2 d-flex justify-content-between align-items-center">
                        <strong>{{ $resource->isFree() ? 'Gratuito' : 'Bs. ' . number_format($resource->hourly_rate, 2) . ' / h' }}</strong>
                        <small class="text-muted"><i class="bi bi-clock"></i> {{ substr($resource->opening_time, 0, 5) }}–{{ substr($resource->closing_time, 0, 5) }}</small>
                    </div>
                    @if(in_array($rol, ['admin', 'gerente', 'tecnico']))
                        <div class="small text-muted"><i class="bi bi-person-gear"></i>
                            {{ $resource->technicians->isEmpty() ? 'Sin técnico asignado' : $resource->technicians->pluck('name')->implode(', ') }}</div>
                    @endif
                    <div class="actions mt-2">
                        <a href="/recursos/{{ $resource->id }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i> Ver ficha</a>
                        @if($rol === 'externo' && $resource->status === 'disponible')
                            <a href="/reservas?recurso={{ $resource->id }}" class="btn btn-sm btn-custom"><i class="bi bi-calendar-plus"></i> Reservar</a>
                        @endif
                        @if($puede)
                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditar{{ $resource->id }}"><i class="bi bi-pencil"></i> Editar</button>
                            <form action="/recursos/{{ $resource->id }}" method="POST" data-submit-once>
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12"><div class="alert alert-info">No hay recursos que coincidan.</div></div>
    @endforelse
</div>

@if($canManage)
    @foreach($resources->whereIn('id', $manageableIds) as $resource)
        <div class="modal fade resource-modal" id="modalEditar{{ $resource->id }}" tabindex="-1">
            <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered">
                <form class="modal-content" action="/recursos/{{ $resource->id }}" method="POST" enctype="multipart/form-data">
                    @csrf @method('PUT')
                    <div class="modal-header"><h5 class="modal-title">Editar {{ $resource->name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        @include('partials.resource-form', ['resource' => $resource, 'laboratoryTypes' => $laboratoryTypes, 'technicians' => $technicians])
                    </div>
                    <div class="modal-footer"><button type="submit" class="btn btn-custom">Guardar cambios</button></div>
                </form>
            </div>
        </div>

        @foreach($resource->images as $img)
            <form id="imgDel{{ $img->id }}" action="/recursos/imagenes/{{ $img->id }}" method="POST" class="d-none" data-submit-once>@csrf @method('DELETE')</form>
            <form id="imgCover{{ $img->id }}" action="/recursos/imagenes/{{ $img->id }}/portada" method="POST" class="d-none">@csrf</form>
        @endforeach
    @endforeach

    <div class="modal fade resource-modal" id="modalCrearRecurso" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form class="modal-content" action="/recursos" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header"><h5 class="modal-title">Nuevo recurso</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    @include('partials.resource-form', ['resource' => null, 'laboratoryTypes' => $laboratoryTypes, 'technicians' => $technicians])
                </div>
                <div class="modal-footer"><button type="submit" class="btn btn-custom">Guardar recurso</button></div>
            </form>
        </div>
    </div>

    @push('scripts')
    <script>
    /* Vista previa de las fotografías antes de guardar; permite elegir la portada entre las nuevas. */
    document.addEventListener('change', function (e) {
        var input = e.target.closest('[data-image-input]');
        if (!input) return;
        var box = input.parentElement.querySelector('[data-image-preview]');
        box.innerHTML = '';
        Array.prototype.slice.call(input.files).forEach(function (file, i) {
            var col = document.createElement('div'); col.className = 'col-4 col-md-3';
            var ok = /^image\/(jpeg|png|webp)$/.test(file.type) && file.size <= 3 * 1024 * 1024;
            col.innerHTML = '<div class="border rounded p-1 text-center small' + (ok ? '' : ' border-danger') + '">' +
                (ok ? '<img style="width:100%;height:70px;object-fit:cover;border-radius:6px;">' : '<div class="text-danger py-3">No válida</div>') +
                '<div class="text-truncate" title="' + file.name.replace(/"/g, '') + '">' + file.name.replace(/</g, '') + '</div>' +
                (ok ? '<label class="d-block"><input type="radio" name="cover_index" value="' + i + '"> Portada</label>' : '<span class="text-danger">máx. 3 MB · JPG/PNG/WEBP</span>') +
                '</div>';
            box.appendChild(col);
            if (ok) col.querySelector('img').src = URL.createObjectURL(file);
        });
    });
    </script>
    @endpush
@endif
@endsection
