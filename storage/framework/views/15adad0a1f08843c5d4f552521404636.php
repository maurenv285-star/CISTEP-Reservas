<?php $__env->startSection('content'); ?>
<?php use App\Support\Cistep; ?>

<div class="page-head"><div><h3>Panel del técnico</h3><p>Solicitudes de tus recursos, calendario operativo y fotos.</p></div></div>

<?php if($totalRecursos === 0): ?>
    <div class="alert alert-warning">Aún no tienes recursos asignados. Registra uno en <a href="/recursos">Recursos</a> o pide que te asignen los que te corresponden.</div>
<?php endif; ?>

<div class="row g-3 mb-3">
    <?php $__currentLoopData = [
        ['Mis recursos', $totalRecursos, 'box-seam', '/recursos?asignados=1'],
        ['Por revisar', $pendientes, 'inbox', '/reservas?estado=' . Cistep::PENDIENTE],
        ['Esperando pago', $esperandoPago, 'hourglass-split', '/reservas?estado=' . Cistep::APROBADA_PAGO],
        ['Confirmadas', $confirmadas, 'check2-circle', '/reservas?estado=' . Cistep::CONFIRMADA],
    ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $value, $icon, $url]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="col-6 col-xl-3">
            <?php echo $__env->make('partials.dashboard-card', compact('label', 'value', 'icon', 'url'), array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>

<div class="actions mb-3">
    <a href="/reservas" class="btn btn-navy"><i class="bi bi-inboxes"></i> Revisar solicitudes</a>
    <a href="/recursos" class="btn btn-outline-secondary"><i class="bi bi-images"></i> Recursos</a>
    <a href="/calendario" class="btn btn-outline-secondary"><i class="bi bi-calendar-week"></i> Calendario y bloqueos</a>
</div>

<div class="table-container">
    <h5 class="fw-bold mb-3" style="color:#1B3A57;">Próximas solicitudes por revisar</h5>
    <div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead><tr><th>Solicitante</th><th>Recursos</th><th>Fecha y horario</th><th>Estado</th></tr></thead>
        <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $porRevisar; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $reserva): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php $list = $reserva->allResources(); ?>
                <tr>
                    <td><?php echo e($reserva->user->name); ?></td>
                    <td><?php echo e($list->first()?->name); ?><?php if($list->count() > 1): ?> <span class="badge-soft muted">+<?php echo e($list->count() - 1); ?></span><?php endif; ?></td>
                    <td class="text-nowrap"><?php echo e(\Carbon\Carbon::parse(substr((string) $reserva->reservation_date, 0, 10))->format('d/m/Y')); ?> · <?php echo e(substr($reserva->start_time,0,5)); ?>–<?php echo e(substr($reserva->end_time,0,5)); ?></td>
                    <td><span class="badge-soft <?php echo e(Cistep::reservationSoft($reserva->status)); ?>"><?php echo e(Cistep::reservationLabel($reserva->status)); ?></span></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="4" class="text-center text-muted py-3">No hay solicitudes pendientes.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\cistep-reservas\resources\views/dashboard-tecnico.blade.php ENDPATH**/ ?>