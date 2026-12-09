<?php $__env->startSection('content'); ?>
<?php
    use App\Support\Cistep;
    $rol = session('rol');
    $statusSoft = ['disponible' => 'ok', 'mantenimiento' => 'warn', 'inactivo' => 'muted'];
    $days = collect($resource->openDays())->map(fn ($d) => Cistep::days()[$d] ?? '')->implode(', ');
    $features = collect(preg_split('/\r\n|\r|\n/', (string) $resource->features))->map('trim')->filter()->values();
?>

<div class="page-head">
    <div>
        <a href="/recursos" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Volver a recursos</a>
        <h3 class="mt-1"><?php echo e($resource->name); ?></h3>
        <p><?php echo e(ucfirst($resource->type)); ?><?php if($resource->laboratoryType): ?> · <?php echo e($resource->laboratoryType->name); ?><?php endif; ?></p>
    </div>
    <div class="actions">
        <?php if($rol === 'externo' && $resource->status === 'disponible'): ?>
            <a href="/reservas?recurso=<?php echo e($resource->id); ?>" class="btn btn-custom"><i class="bi bi-calendar-plus"></i> Reservar</a>
        <?php endif; ?>
        <a href="/calendario?recurso=<?php echo e($resource->id); ?>" class="btn btn-outline-secondary"><i class="bi bi-calendar-week"></i> Ver calendario</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="panel">
            <div id="galeria" class="carousel slide" data-bs-ride="false">
                <div class="carousel-inner rounded-3 overflow-hidden">
                    <?php $__empty_1 = true; $__currentLoopData = $resource->images; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $img): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <div class="carousel-item <?php echo e($i === 0 ? 'active' : ''); ?>">
                            <img src="<?php echo e($img->url()); ?>" class="d-block w-100" style="aspect-ratio:16/10;object-fit:cover;" alt="Fotografía <?php echo e($i + 1); ?> de <?php echo e($resource->name); ?>">
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <div class="carousel-item active">
                            <img src="<?php echo e($resource->coverUrl()); ?>" class="d-block w-100" style="aspect-ratio:16/10;object-fit:cover;" alt="Sin fotografías">
                        </div>
                    <?php endif; ?>
                </div>
                <?php if($resource->images->count() > 1): ?>
                    <button class="carousel-control-prev" type="button" data-bs-target="#galeria" data-bs-slide="prev"><span class="carousel-control-prev-icon"></span><span class="visually-hidden">Anterior</span></button>
                    <button class="carousel-control-next" type="button" data-bs-target="#galeria" data-bs-slide="next"><span class="carousel-control-next-icon"></span><span class="visually-hidden">Siguiente</span></button>
                <?php endif; ?>
            </div>
            <?php if($resource->images->count() > 1): ?>
                <div class="d-flex gap-2 mt-2 flex-wrap">
                    <?php $__currentLoopData = $resource->images; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $img): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <button type="button" class="p-0 border-0 bg-transparent" data-bs-target="#galeria" data-bs-slide-to="<?php echo e($i); ?>" aria-label="Foto <?php echo e($i + 1); ?>">
                            <img src="<?php echo e($img->url()); ?>" alt="" width="72" height="52" class="rounded" style="object-fit:cover;">
                        </button>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            <?php endif; ?>
            <?php if($resource->images->isEmpty()): ?>
                <p class="small text-muted mt-2 mb-0">Este recurso aún no tiene fotografías propias; se muestra una imagen predeterminada.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="panel mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h5 class="fw-bold mb-0" style="color:#1B3A57;">Información</h5>
                <span class="badge-soft <?php echo e($statusSoft[$resource->status] ?? 'muted'); ?>"><?php echo e(ucfirst($resource->status)); ?></span>
            </div>
            <dl class="row small mb-0">
                <dt class="col-5 text-muted fw-normal">Tarifa</dt>
                <dd class="col-7 fw-semibold"><?php echo e($resource->isFree() ? 'Gratuito' : 'Bs. ' . number_format($resource->hourly_rate, 2) . ' por hora'); ?></dd>
                <dt class="col-5 text-muted fw-normal">Horario</dt>
                <dd class="col-7"><?php echo e(substr($resource->opening_time, 0, 5)); ?> a <?php echo e(substr($resource->closing_time, 0, 5)); ?> h</dd>
                <dt class="col-5 text-muted fw-normal">Días</dt><dd class="col-7"><?php echo e($days ?: '—'); ?></dd>
                <?php if($resource->capacity): ?><dt class="col-5 text-muted fw-normal">Capacidad</dt><dd class="col-7"><?php echo e($resource->capacity); ?> personas</dd><?php endif; ?>
                <?php if($resource->location): ?><dt class="col-5 text-muted fw-normal">Ubicación</dt><dd class="col-7"><?php echo e($resource->location); ?></dd><?php endif; ?>
                <?php if(in_array($rol, ['admin', 'gerente', 'tecnico'])): ?>
                    <dt class="col-5 text-muted fw-normal">Técnicos</dt>
                    <dd class="col-7"><?php echo e($resource->technicians->isEmpty() ? 'Sin técnico asignado' : $resource->technicians->pluck('name')->implode(', ')); ?></dd>
                <?php endif; ?>
            </dl>
            <?php if($resource->description): ?><hr><p class="small mb-0"><?php echo e($resource->description); ?></p><?php endif; ?>
        </div>

        <?php if($features->isNotEmpty()): ?>
            <div class="panel mb-3">
                <h6 class="fw-bold" style="color:#1B3A57;">Características</h6>
                <ul class="small mb-0 ps-3"><?php $__currentLoopData = $features; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($f); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul>
            </div>
        <?php endif; ?>

        <div class="panel">
            <h6 class="fw-bold" style="color:#1B3A57;">Mantenimientos y bloqueos (próximos 30 días)</h6>
            <?php $__empty_1 = true; $__currentLoopData = $blocks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <div class="d-flex justify-content-between small py-1 border-bottom">
                    <span><i class="bi bi-tools me-1"></i><?php echo e(\Carbon\Carbon::parse($b->block_date)->format('d/m/Y')); ?> · <?php echo e(substr($b->start_time, 0, 5)); ?>–<?php echo e(substr($b->end_time, 0, 5)); ?></span>
                    <span class="text-muted"><?php echo e(ucfirst($b->type ?? 'bloqueo')); ?></span>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <p class="small text-muted mb-0">Sin mantenimientos ni bloqueos programados.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\cistep-reservas\resources\views/recurso-detalle.blade.php ENDPATH**/ ?>