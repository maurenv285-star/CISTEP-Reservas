@extends('layouts.app')

@section('content')
@php
    use App\Support\Cistep;
    $rol = session('rol');
    $statusSoft = ['disponible' => 'ok', 'mantenimiento' => 'warn', 'inactivo' => 'muted'];
    $days = collect($resource->openDays())->map(fn ($d) => Cistep::days()[$d] ?? '')->implode(', ');
    $features = collect(preg_split('/\r\n|\r|\n/', (string) $resource->features))->map('trim')->filter()->values();
@endphp

<div class="page-head">
    <div>
        <a href="/recursos" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Volver a recursos</a>
        <h3 class="mt-1">{{ $resource->name }}</h3>
        <p>{{ ucfirst($resource->type) }}@if($resource->laboratoryType) · {{ $resource->laboratoryType->name }}@endif</p>
    </div>
    <div class="actions">
        @if($rol === 'externo' && $resource->status === 'disponible')
            <a href="/reservas?recurso={{ $resource->id }}" class="btn btn-custom"><i class="bi bi-calendar-plus"></i> Reservar</a>
        @endif
        <a href="/calendario?recurso={{ $resource->id }}" class="btn btn-outline-secondary"><i class="bi bi-calendar-week"></i> Ver calendario</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="panel">
            <div id="galeria" class="carousel slide" data-bs-ride="false">
                <div class="carousel-inner rounded-3 overflow-hidden">
                    @forelse($resource->images as $i => $img)
                        <div class="carousel-item {{ $i === 0 ? 'active' : '' }}">
                            <img src="{{ $img->url() }}" class="d-block w-100" style="aspect-ratio:16/10;object-fit:cover;" alt="Fotografía {{ $i + 1 }} de {{ $resource->name }}">
                        </div>
                    @empty
                        <div class="carousel-item active">
                            <img src="{{ $resource->coverUrl() }}" class="d-block w-100" style="aspect-ratio:16/10;object-fit:cover;" alt="Sin fotografías">
                        </div>
                    @endforelse
                </div>
                @if($resource->images->count() > 1)
                    <button class="carousel-control-prev" type="button" data-bs-target="#galeria" data-bs-slide="prev"><span class="carousel-control-prev-icon"></span><span class="visually-hidden">Anterior</span></button>
                    <button class="carousel-control-next" type="button" data-bs-target="#galeria" data-bs-slide="next"><span class="carousel-control-next-icon"></span><span class="visually-hidden">Siguiente</span></button>
                @endif
            </div>
            @if($resource->images->count() > 1)
                <div class="d-flex gap-2 mt-2 flex-wrap">
                    @foreach($resource->images as $i => $img)
                        <button type="button" class="p-0 border-0 bg-transparent" data-bs-target="#galeria" data-bs-slide-to="{{ $i }}" aria-label="Foto {{ $i + 1 }}">
                            <img src="{{ $img->url() }}" alt="" width="72" height="52" class="rounded" style="object-fit:cover;">
                        </button>
                    @endforeach
                </div>
            @endif
            @if($resource->images->isEmpty())
                <p class="small text-muted mt-2 mb-0">Este recurso aún no tiene fotografías propias; se muestra una imagen predeterminada.</p>
            @endif
        </div>
    </div>

    <div class="col-lg-5">
        <div class="panel mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h5 class="fw-bold mb-0" style="color:#1B3A57;">Información</h5>
                <span class="badge-soft {{ $statusSoft[$resource->status] ?? 'muted' }}">{{ ucfirst($resource->status) }}</span>
            </div>
            <dl class="row small mb-0">
                <dt class="col-5 text-muted fw-normal">Tarifa</dt>
                <dd class="col-7 fw-semibold">{{ $resource->isFree() ? 'Gratuito' : 'Bs. ' . number_format($resource->hourly_rate, 2) . ' por hora' }}</dd>
                <dt class="col-5 text-muted fw-normal">Horario</dt>
                <dd class="col-7">{{ substr($resource->opening_time, 0, 5) }} a {{ substr($resource->closing_time, 0, 5) }} h</dd>
                <dt class="col-5 text-muted fw-normal">Días</dt><dd class="col-7">{{ $days ?: '—' }}</dd>
                @if($resource->capacity)<dt class="col-5 text-muted fw-normal">Capacidad</dt><dd class="col-7">{{ $resource->capacity }} personas</dd>@endif
                @if($resource->location)<dt class="col-5 text-muted fw-normal">Ubicación</dt><dd class="col-7">{{ $resource->location }}</dd>@endif
                @if(in_array($rol, ['admin', 'gerente', 'tecnico']))
                    <dt class="col-5 text-muted fw-normal">Técnicos</dt>
                    <dd class="col-7">{{ $resource->technicians->isEmpty() ? 'Sin técnico asignado' : $resource->technicians->pluck('name')->implode(', ') }}</dd>
                @endif
            </dl>
            @if($resource->description)<hr><p class="small mb-0">{{ $resource->description }}</p>@endif
        </div>

        @if($features->isNotEmpty())
            <div class="panel mb-3">
                <h6 class="fw-bold" style="color:#1B3A57;">Características</h6>
                <ul class="small mb-0 ps-3">@foreach($features as $f)<li>{{ $f }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="panel">
            <h6 class="fw-bold" style="color:#1B3A57;">Mantenimientos y bloqueos (próximos 30 días)</h6>
            @forelse($blocks as $b)
                <div class="d-flex justify-content-between small py-1 border-bottom">
                    <span><i class="bi bi-tools me-1"></i>{{ \Carbon\Carbon::parse($b->block_date)->format('d/m/Y') }} · {{ substr($b->start_time, 0, 5) }}–{{ substr($b->end_time, 0, 5) }}</span>
                    <span class="text-muted">{{ ucfirst($b->type ?? 'bloqueo') }}</span>
                </div>
            @empty
                <p class="small text-muted mb-0">Sin mantenimientos ni bloqueos programados.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
