<div class="mb-3">
    <label class="form-label fw-bold">Nombre</label>
    <input type="text" name="name" class="form-control" required
           value="{{ old('name', $resource->name ?? '') }}">
</div>

<div class="mb-3">
    <label class="form-label fw-bold">Tipo de laboratorio</label>
    <select name="laboratory_type_id" class="form-select">
        <option value="">-- Ninguno / equipo suelto --</option>
        @foreach($laboratoryTypes as $labType)
            <option value="{{ $labType->id }}"
                @selected(old('laboratory_type_id', $resource->laboratory_type_id ?? null) == $labType->id)>
                {{ $labType->name }}
            </option>
        @endforeach
    </select>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label fw-bold">Categoría</label>
        <select name="type" class="form-select" required>
            @foreach(['laboratorio' => 'Laboratorio', 'sala' => 'Sala', 'equipo' => 'Equipo'] as $value => $label)
                <option value="{{ $value }}"
                    @selected(old('type', $resource->type ?? '') === $value)>
                    {{ $label }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label fw-bold">Estado</label>
        <select name="status" class="form-select" required>
            @foreach(['disponible' => 'Disponible', 'mantenimiento' => 'Mantenimiento', 'inactivo' => 'Inactivo'] as $value => $label)
                <option value="{{ $value }}"
                    @selected(old('status', $resource->status ?? 'disponible') === $value)>
                    {{ $label }}
                </option>
            @endforeach
        </select>
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label fw-bold">Capacidad</label>
        <input type="number" name="capacity" class="form-control" min="1"
               value="{{ old('capacity', $resource->capacity ?? '') }}">
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label fw-bold">Ubicación</label>
        <input type="text" name="location" class="form-control"
               value="{{ old('location', $resource->location ?? '') }}">
    </div>
</div>

<div class="mb-3">
    <label class="form-label fw-bold">Descripción</label>
    <textarea name="description" class="form-control" rows="2">{{ old('description', $resource->description ?? '') }}</textarea>
</div>

<div class="mb-3">
    <label class="form-label fw-bold">Características</label>
    <textarea name="features" class="form-control" rows="3" maxlength="1500" placeholder="Una por línea. Ej.: 20 computadoras&#10;Proyector&#10;Aire acondicionado">{{ old('features', $resource->features ?? '') }}</textarea>
    <small class="text-muted">Equipamiento y condiciones que el usuario debe conocer (una por línea).</small>
</div>

<hr>
<h6 class="fw-bold" style="color:#1B3A57;">Tarifa y horario de atención</h6>

<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label fw-bold">Tarifa por hora (Bs.)</label>
        <input type="number" name="hourly_rate" class="form-control" min="0" step="0.01" required
               value="{{ old('hourly_rate', $resource->hourly_rate ?? 0) }}">
        <small class="text-muted">0 = gratuito</small>
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label fw-bold">Abre</label>
        <input type="time" name="opening_time" class="form-control" required
               value="{{ old('opening_time', $resource ? $resource->opening_time : config('cistep.opening')) }}">
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label fw-bold">Cierra</label>
        <input type="time" name="closing_time" class="form-control" required
               value="{{ old('closing_time', $resource ? $resource->closing_time : config('cistep.closing')) }}">
    </div>
</div>

@php
    $diasActuales = old('open_days', $resource ? $resource->openDays() : [1,2,3,4,5,6]);
@endphp
<div class="mb-3">
    <label class="form-label fw-bold">Días de atención</label>
    <div class="d-flex flex-wrap gap-3">
        @foreach(\App\Support\Cistep::days() as $num => $dia)
            <label class="small"><input type="checkbox" name="open_days[]" value="{{ $num }}" @checked(in_array($num, $diasActuales))> {{ $dia }}</label>
        @endforeach
    </div>
</div>

<h6 class="fw-bold mt-3" style="color:#1B3A57;">Técnicos responsables</h6>
@php
    $asignados = old('technician_ids', $resource ? $resource->technicians->pluck('id')->all() : []);
@endphp
@forelse($technicians as $tech)
    <label class="d-block small">
        <input type="checkbox" name="technician_ids[]" value="{{ $tech->id }}" @checked(in_array($tech->id, $asignados))>
        {{ $tech->name }} <span class="text-muted">({{ $tech->email }})</span>
    </label>
@empty
    <p class="small text-muted mb-0">No hay usuarios con rol Técnico. Créalos en Usuarios.</p>
@endforelse
<small class="text-muted">Solo los técnicos asignados ven, aprueban y bloquean horarios de este recurso.</small>


<hr>
<h6 class="fw-bold" style="color:#1B3A57;">Fotografías</h6>
@if($resource && $resource->images->isNotEmpty())
    <div class="row g-2 mb-2">
        @foreach($resource->images as $img)
            <div class="col-4 col-md-3">
                <div class="border rounded p-1 text-center small">
                    <img src="{{ $img->url() }}" alt="" style="width:100%;height:70px;object-fit:cover;border-radius:6px;">
                    @if($img->is_cover)
                        <span class="badge bg-success mt-1">Portada</span>
                    @else
                        <button type="submit" form="imgCover{{ $img->id }}" class="btn btn-link btn-sm p-0 d-block mx-auto">Hacer portada</button>
                    @endif
                    <button type="submit" form="imgDel{{ $img->id }}" class="btn btn-link btn-sm text-danger p-0">Eliminar</button>
                </div>
            </div>
        @endforeach
    </div>
@endif
<input type="file" name="images[]" class="form-control" multiple data-image-input
       accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
<small class="text-muted d-block mb-2">JPG, PNG o WEBP · máx. 3 MB cada una · hasta 8 por recurso. Sin fotografías se muestra una imagen predeterminada.</small>
<div class="row g-2" data-image-preview></div>
