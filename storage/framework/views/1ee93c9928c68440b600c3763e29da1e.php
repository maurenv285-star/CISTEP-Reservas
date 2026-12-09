<?php $__env->startSection('content'); ?>

<div class="page-head"><div><h3>Registro de actividad</h3><p>Quién hizo qué y cuándo.</p></div></div>

<div class="panel mb-3 py-3">
    <form method="GET" action="/actividad" class="row g-3 align-items-end">
        <div class="col-md-6">
            <label class="form-label fw-bold small">Tipo de acción</label>
            <select name="accion" class="form-select">
                <option value="">Todas</option>
                <?php $__currentLoopData = ['reserva' => 'Reservas', 'pago' => 'Pagos y devoluciones', 'recurso' => 'Recursos y tarifas', 'usuario' => 'Usuarios', 'configuracion' => 'Configuración', 'bloqueo' => 'Bloqueos']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $v => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($v); ?>" <?php if(request('accion') === $v): echo 'selected'; endif; ?>><?php echo e($l); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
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
            <?php $__empty_1 = true; $__currentLoopData = $logs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td class="text-nowrap"><?php echo e($log->created_at->format('d/m/Y H:i')); ?></td>
                    <td><?php echo e($log->user->name ?? 'Sistema'); ?></td>
                    <td><span class="badge bg-secondary"><?php echo e($log->action); ?></span></td>
                    <td><?php echo e($log->description); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="4" class="text-center text-muted">Aún no hay actividad registrada.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
    <?php echo e($logs->links()); ?>

</div>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\cistep-reservas\resources\views/actividad.blade.php ENDPATH**/ ?>