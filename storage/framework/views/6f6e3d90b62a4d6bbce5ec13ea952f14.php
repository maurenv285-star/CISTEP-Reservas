<?php $__env->startSection('content'); ?>
<?php use App\Support\Cistep; ?>

<div class="page-head"><div><h3>Panel del gerente</h3><p>Pagos, devoluciones, ocupación e ingresos.</p></div></div>

<div class="row g-3 mb-3">
    <?php $__currentLoopData = [
        ['Comprobantes por revisar', $pagosPorRevisar, 'inbox', '/pagos?estado=' . Cistep::EN_REVISION],
        ['Ingresos validados', 'Bs. ' . number_format($totalRecaudado, 2), 'cash-coin', '/pagos?estado=' . Cistep::VALIDADO],
        ['Reservas', $totalReservas, 'calendar-check', '/reservas'],
        ['Recursos disponibles', $recursosDisponibles, 'box-seam', '/recursos?estado=disponible'],
        ['En mantenimiento', $recursosMantenimiento, 'tools', '/recursos?estado=mantenimiento'],
    ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $value, $icon, $url]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="col-6 col-xl">
            <?php echo $__env->make('partials.dashboard-card', compact('label', 'value', 'icon', 'url'), array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>

<div class="actions mb-3">
    <a href="/pagos" class="btn btn-navy"><i class="bi bi-credit-card"></i> Pagos y comprobantes</a>
    <a href="/reportes" class="btn btn-outline-secondary"><i class="bi bi-file-earmark-text"></i> Reportes</a>
    <a href="/estadisticas" class="btn btn-outline-secondary"><i class="bi bi-bar-chart"></i> Estadísticas</a>
</div>

<div class="table-container">
    <h5 class="fw-bold mb-3" style="color:#1B3A57;">Recursos más solicitados</h5>
    <table class="table table-hover align-middle">
        <thead><tr><th>Recurso</th><th class="text-end">Solicitudes</th></tr></thead>
        <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $ocupacionPorRecurso; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $recurso): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr><td><?php echo e($recurso->name); ?></td><td class="text-end"><?php echo e($recurso->bookings_count); ?></td></tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="2" class="text-center text-muted py-3">Sin datos aún.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\cistep-reservas\resources\views/dashboard-gerente.blade.php ENDPATH**/ ?>