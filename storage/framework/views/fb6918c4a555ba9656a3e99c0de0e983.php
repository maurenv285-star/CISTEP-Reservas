<div class="mb-3">
    <label class="form-label fw-bold">Nombre</label>
    <input type="text" name="name" class="form-control" required
           value="<?php echo e(old('name', $resource->name ?? '')); ?>">
</div>

<div class="mb-3">
    <label class="form-label fw-bold">Tipo de laboratorio</label>
    <select name="laboratory_type_id" class="form-select">
        <option value="">-- Ninguno / equipo suelto --</option>
        <?php $__currentLoopData = $laboratoryTypes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $labType): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <option value="<?php echo e($labType->id); ?>"
                <?php if(old('laboratory_type_id', $resource->laboratory_type_id ?? null) == $labType->id): echo 'selected'; endif; ?>>
                <?php echo e($labType->name); ?>

            </option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label fw-bold">Categoría</label>
        <select name="type" class="form-select" required>
            <?php $__currentLoopData = ['laboratorio' => 'Laboratorio', 'sala' => 'Sala', 'equipo' => 'Equipo']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($value); ?>"
                    <?php if(old('type', $resource->type ?? '') === $value): echo 'selected'; endif; ?>>
                    <?php echo e($label); ?>

                </option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label fw-bold">Estado</label>
        <select name="status" class="form-select" required>
            <?php $__currentLoopData = ['disponible' => 'Disponible', 'mantenimiento' => 'Mantenimiento', 'inactivo' => 'Inactivo']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($value); ?>"
                    <?php if(old('status', $resource->status ?? 'disponible') === $value): echo 'selected'; endif; ?>>
                    <?php echo e($label); ?>

                </option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label fw-bold">Capacidad</label>
        <input type="number" name="capacity" class="form-control" min="1"
               value="<?php echo e(old('capacity', $resource->capacity ?? '')); ?>">
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label fw-bold">Ubicación</label>
        <input type="text" name="location" class="form-control"
               value="<?php echo e(old('location', $resource->location ?? '')); ?>">
    </div>
</div>

<div class="mb-3">
    <label class="form-label fw-bold">Descripción</label>
    <textarea name="description" class="form-control" rows="2"><?php echo e(old('description', $resource->description ?? '')); ?></textarea>
</div>

<div class="mb-3">
    <label class="form-label fw-bold">Características</label>
    <textarea name="features" class="form-control" rows="3" maxlength="1500" placeholder="Una por línea. Ej.: 20 computadoras&#10;Proyector&#10;Aire acondicionado"><?php echo e(old('features', $resource->features ?? '')); ?></textarea>
    <small class="text-muted">Equipamiento y condiciones que el usuario debe conocer (una por línea).</small>
</div>

<hr>
<h6 class="fw-bold" style="color:#1B3A57;">Tarifa y horario de atención</h6>

<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label fw-bold">Tarifa por hora (Bs.)</label>
        <input type="number" name="hourly_rate" class="form-control" min="0" step="0.01" required
               value="<?php echo e(old('hourly_rate', $resource->hourly_rate ?? 0)); ?>">
        <small class="text-muted">0 = gratuito</small>
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label fw-bold">Abre</label>
        <input type="time" name="opening_time" class="form-control" required
               value="<?php echo e(old('opening_time', $resource ? $resource->opening_time : config('cistep.opening'))); ?>">
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label fw-bold">Cierra</label>
        <input type="time" name="closing_time" class="form-control" required
               value="<?php echo e(old('closing_time', $resource ? $resource->closing_time : config('cistep.closing'))); ?>">
    </div>
</div>

<?php
    $diasActuales = old('open_days', $resource ? $resource->openDays() : [1,2,3,4,5,6]);
?>
<div class="mb-3">
    <label class="form-label fw-bold">Días de atención</label>
    <div class="d-flex flex-wrap gap-3">
        <?php $__currentLoopData = \App\Support\Cistep::days(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $num => $dia): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <label class="small"><input type="checkbox" name="open_days[]" value="<?php echo e($num); ?>" <?php if(in_array($num, $diasActuales)): echo 'checked'; endif; ?>> <?php echo e($dia); ?></label>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
</div>

<h6 class="fw-bold mt-3" style="color:#1B3A57;">Técnicos responsables</h6>
<?php
    $asignados = old('technician_ids', $resource ? $resource->technicians->pluck('id')->all() : []);
?>
<?php $__empty_1 = true; $__currentLoopData = $technicians; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tech): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <label class="d-block small">
        <input type="checkbox" name="technician_ids[]" value="<?php echo e($tech->id); ?>" <?php if(in_array($tech->id, $asignados)): echo 'checked'; endif; ?>>
        <?php echo e($tech->name); ?> <span class="text-muted">(<?php echo e($tech->email); ?>)</span>
    </label>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <p class="small text-muted mb-0">No hay usuarios con rol Técnico. Créalos en Usuarios.</p>
<?php endif; ?>
<small class="text-muted">Solo los técnicos asignados ven, aprueban y bloquean horarios de este recurso.</small>


<hr>
<h6 class="fw-bold" style="color:#1B3A57;">Fotografías</h6>
<?php if($resource && $resource->images->isNotEmpty()): ?>
    <div class="row g-2 mb-2">
        <?php $__currentLoopData = $resource->images; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $img): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="col-4 col-md-3">
                <div class="border rounded p-1 text-center small">
                    <img src="<?php echo e($img->url()); ?>" alt="" style="width:100%;height:70px;object-fit:cover;border-radius:6px;">
                    <?php if($img->is_cover): ?>
                        <span class="badge bg-success mt-1">Portada</span>
                    <?php else: ?>
                        <button type="submit" form="imgCover<?php echo e($img->id); ?>" class="btn btn-link btn-sm p-0 d-block mx-auto">Hacer portada</button>
                    <?php endif; ?>
                    <button type="submit" form="imgDel<?php echo e($img->id); ?>" class="btn btn-link btn-sm text-danger p-0">Eliminar</button>
                </div>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
<?php endif; ?>
<input type="file" name="images[]" class="form-control" multiple data-image-input
       accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
<small class="text-muted d-block mb-2">JPG, PNG o WEBP · máx. 3 MB cada una · hasta 8 por recurso. Sin fotografías se muestra una imagen predeterminada.</small>
<div class="row g-2" data-image-preview></div>
<?php /**PATH C:\laragon\www\cistep-reservas\resources\views/partials/resource-form.blade.php ENDPATH**/ ?>