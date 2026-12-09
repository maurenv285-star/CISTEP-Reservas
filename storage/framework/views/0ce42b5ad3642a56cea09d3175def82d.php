<?php $__env->startSection('content'); ?>
<?php
    use App\Support\Cistep;
    $rol = session('rol');
    $statusSoft = ['disponible' => 'ok', 'mantenimiento' => 'warn', 'inactivo' => 'muted'];
?>

<div class="page-head">
    <div>
        <h3><?php echo e($canManage ? 'Recursos' : 'Recursos y laboratorios'); ?></h3>
        <?php if($assignedOnly): ?>
            <p>Recursos que tienes asignados. <a href="/recursos">Ver todo el catálogo</a></p>
        <?php elseif($withoutTechnician): ?>
            <p>Recursos sin técnico asignado. <a href="/recursos">Ver todo el catálogo</a></p>
        <?php else: ?>
            <p><?php echo e($canManage ? 'Registra y edita tus recursos, sus tarifas, horarios y fotografías.' : 'Catálogo con fotos, tarifas y horarios de atención.'); ?></p>
        <?php endif; ?>
    </div>
    <?php if($canManage): ?>
        <button class="btn btn-custom" data-bs-toggle="modal" data-bs-target="#modalCrearRecurso"><i class="bi bi-plus-lg"></i> Nuevo recurso</button>
    <?php endif; ?>
</div>

<?php if(session('success')): ?><div class="alert alert-success"><?php echo e(session('success')); ?></div><?php endif; ?>
<?php if(session('error')): ?><div class="alert alert-danger"><?php echo e(session('error')); ?></div><?php endif; ?>
<?php if($errors->any()): ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($e); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul></div>
<?php endif; ?>

<form method="GET" action="/recursos" class="panel mb-3 py-2">
    <?php if($assignedOnly): ?><input type="hidden" name="asignados" value="1"><?php endif; ?>
    <?php if($withoutTechnician): ?><input type="hidden" name="sin_tecnico" value="1"><?php endif; ?>
    <div class="row g-2 align-items-end">
        <div class="col-md-4"><label class="form-label small mb-0">Buscar</label>
            <input type="search" name="q" class="form-control form-control-sm" value="<?php echo e(request('q')); ?>" placeholder="Nombre del recurso"></div>
        <div class="col-md-3"><label class="form-label small mb-0">Categoría</label>
            <select name="tipo" class="form-select form-select-sm">
                <option value="">Todas</option>
                <?php $__currentLoopData = ['laboratorio' => 'Laboratorio', 'sala' => 'Sala', 'equipo' => 'Equipo']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $v => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($v); ?>" <?php if(request('tipo') === $v): echo 'selected'; endif; ?>><?php echo e($l); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select></div>
        <div class="col-md-3"><label class="form-label small mb-0">Estado</label>
            <select name="estado" class="form-select form-select-sm">
                <option value="">Todos</option>
                <?php $__currentLoopData = ['disponible' => 'Disponible', 'mantenimiento' => 'Mantenimiento', 'inactivo' => 'Inactivo']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $v => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($v); ?>" <?php if(request('estado') === $v): echo 'selected'; endif; ?>><?php echo e($l); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select></div>
        <div class="col-md-2 d-flex gap-1">
            <button class="btn btn-navy btn-sm flex-grow-1">Filtrar</button>
            <a href="<?php echo e($assignedOnly ? '/recursos?asignados=1' : ($withoutTechnician ? '/recursos?sin_tecnico=1' : '/recursos')); ?>" class="btn btn-outline-secondary btn-sm" title="Limpiar filtros"><i class="bi bi-x-lg"></i></a>
        </div>
    </div>
</form>

<div class="row g-3">
    <?php $__empty_1 = true; $__currentLoopData = $resources; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $resource): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <?php $puede = $canManage && in_array($resource->id, $manageableIds, true); ?>
        <div class="col-md-6 col-xl-4">
            <div class="dashboard-card res-card">
                <a href="/recursos/<?php echo e($resource->id); ?>" class="position-relative d-block">
                    <img class="cover" src="<?php echo e($resource->coverUrl()); ?>" alt="Fotografía de <?php echo e($resource->name); ?>" loading="lazy">
                    <?php if($resource->images->count() > 1): ?>
                        <span class="badge bg-dark bg-opacity-75 position-absolute bottom-0 end-0 m-2"><i class="bi bi-images"></i> <?php echo e($resource->images->count()); ?></span>
                    <?php endif; ?>
                </a>
                <div class="body">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <a href="/recursos/<?php echo e($resource->id); ?>" class="fw-bold text-decoration-none" style="color:#1B3A57;font-size:17px;"><?php echo e($resource->name); ?></a>
                        <span class="badge-soft <?php echo e($statusSoft[$resource->status] ?? 'muted'); ?>"><?php echo e(ucfirst($resource->status)); ?></span>
                    </div>
                    <div class="small text-muted">
                        <?php echo e(ucfirst($resource->type)); ?><?php if($resource->laboratoryType): ?> · <?php echo e($resource->laboratoryType->name); ?><?php endif; ?>
                        <?php if($resource->capacity): ?> · <i class="bi bi-people"></i> <?php echo e($resource->capacity); ?><?php endif; ?>
                    </div>
                    <?php if($resource->location): ?><div class="small text-muted"><i class="bi bi-geo-alt"></i> <?php echo e($resource->location); ?></div><?php endif; ?>
                    <div class="small"><?php echo e(\Illuminate\Support\Str::limit($resource->description, 90)); ?></div>
                    <div class="mt-auto pt-2 d-flex justify-content-between align-items-center">
                        <strong><?php echo e($resource->isFree() ? 'Gratuito' : 'Bs. ' . number_format($resource->hourly_rate, 2) . ' / h'); ?></strong>
                        <small class="text-muted"><i class="bi bi-clock"></i> <?php echo e(substr($resource->opening_time, 0, 5)); ?>–<?php echo e(substr($resource->closing_time, 0, 5)); ?></small>
                    </div>
                    <?php if(in_array($rol, ['admin', 'gerente', 'tecnico'])): ?>
                        <div class="small text-muted"><i class="bi bi-person-gear"></i>
                            <?php echo e($resource->technicians->isEmpty() ? 'Sin técnico asignado' : $resource->technicians->pluck('name')->implode(', ')); ?></div>
                    <?php endif; ?>
                    <div class="actions mt-2">
                        <a href="/recursos/<?php echo e($resource->id); ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i> Ver ficha</a>
                        <?php if($rol === 'externo' && $resource->status === 'disponible'): ?>
                            <a href="/reservas?recurso=<?php echo e($resource->id); ?>" class="btn btn-sm btn-custom"><i class="bi bi-calendar-plus"></i> Reservar</a>
                        <?php endif; ?>
                        <?php if($puede): ?>
                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditar<?php echo e($resource->id); ?>"><i class="bi bi-pencil"></i> Editar</button>
                            <form action="/recursos/<?php echo e($resource->id); ?>" method="POST" data-submit-once>
                                <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <div class="col-12"><div class="alert alert-info">No hay recursos que coincidan.</div></div>
    <?php endif; ?>
</div>

<?php if($canManage): ?>
    <?php $__currentLoopData = $resources->whereIn('id', $manageableIds); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $resource): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="modal fade resource-modal" id="modalEditar<?php echo e($resource->id); ?>" tabindex="-1">
            <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered">
                <form class="modal-content" action="/recursos/<?php echo e($resource->id); ?>" method="POST" enctype="multipart/form-data">
                    <?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
                    <div class="modal-header"><h5 class="modal-title">Editar <?php echo e($resource->name); ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <?php echo $__env->make('partials.resource-form', ['resource' => $resource, 'laboratoryTypes' => $laboratoryTypes, 'technicians' => $technicians], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    </div>
                    <div class="modal-footer"><button type="submit" class="btn btn-custom">Guardar cambios</button></div>
                </form>
            </div>
        </div>

        <?php $__currentLoopData = $resource->images; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $img): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <form id="imgDel<?php echo e($img->id); ?>" action="/recursos/imagenes/<?php echo e($img->id); ?>" method="POST" class="d-none" data-submit-once><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?></form>
            <form id="imgCover<?php echo e($img->id); ?>" action="/recursos/imagenes/<?php echo e($img->id); ?>/portada" method="POST" class="d-none"><?php echo csrf_field(); ?></form>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

    <div class="modal fade resource-modal" id="modalCrearRecurso" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form class="modal-content" action="/recursos" method="POST" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>
                <div class="modal-header"><h5 class="modal-title">Nuevo recurso</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <?php echo $__env->make('partials.resource-form', ['resource' => null, 'laboratoryTypes' => $laboratoryTypes, 'technicians' => $technicians], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                </div>
                <div class="modal-footer"><button type="submit" class="btn btn-custom">Guardar recurso</button></div>
            </form>
        </div>
    </div>

    <?php $__env->startPush('scripts'); ?>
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
    <?php $__env->stopPush(); ?>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\cistep-reservas\resources\views/recursos.blade.php ENDPATH**/ ?>