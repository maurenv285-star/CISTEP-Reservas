<?php $__env->startSection('content'); ?>
<?php use App\Support\Cistep; ?>

<div class="page-head"><div><h3>Bienvenido</h3><p>Consulta disponibilidad, reserva uno o varios recursos en una sola solicitud y gestiona tus pagos.</p></div></div>

<?php if($pagosPendientes > 0): ?>
    <div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle"></i>
        Tienes <strong><?php echo e($pagosPendientes); ?></strong> pago(s) pendiente(s).
        <a href="/pagos?estado=pendientes">Ver pagos pendientes</a>.
    </div>
<?php endif; ?>

<div class="row g-3 mb-3">
    <?php $__currentLoopData = [['Reservar recursos', 'calendar-plus', '/reservas#form_reserva', 'Mis reservas'], ['Ver recursos', 'box-seam', '/recursos', 'Fotos y tarifas'], ['Calendario', 'calendar-week', '/calendario', 'Disponibilidad'], ['Mis pagos', 'credit-card', '/pagos', 'Comprobantes']]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $icon, $url, $hint]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="col-6 col-xl-3">
            <?php echo $__env->make('partials.dashboard-card', compact('label', 'icon', 'url', 'hint'), array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>

<div class="table-container">
    <h5 class="fw-bold mb-3" style="color:#1B3A57;">Mis últimas reservas</h5>
    <table class="table table-hover align-middle">
        <thead><tr><th>Recursos</th><th>Fecha</th><th>Estado</th></tr></thead>
        <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $misReservas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $reserva): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php $list = $reserva->allResources(); ?>
                <tr>
                    <td><?php echo e($list->pluck('name')->implode(', ')); ?></td>
                    <td><?php echo e(\Carbon\Carbon::parse(substr((string) $reserva->reservation_date, 0, 10))->format('d/m/Y')); ?></td>
                    <td><span class="badge-soft <?php echo e(Cistep::reservationSoft($reserva->status)); ?>"><?php echo e(Cistep::reservationLabel($reserva->status)); ?></span></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="3" class="text-center text-muted py-3">Aún no tienes reservas.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\cistep-reservas\resources\views/dashboard-externo.blade.php ENDPATH**/ ?>