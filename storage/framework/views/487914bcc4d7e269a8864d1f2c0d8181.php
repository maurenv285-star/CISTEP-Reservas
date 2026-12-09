<?php $__env->startSection('content'); ?>
<?php use App\Support\Cistep; ?>

<div class="page-head"><div><h3>Panel del administrador</h3><p>Cuentas, roles, permisos y configuración del sistema. Los recursos y sus fotos los gestionan los técnicos; los pagos, el gerente.</p></div></div>

<div class="row g-3 mb-3">
    <?php $__currentLoopData = [
        ['Usuarios', $totalUsuarios, 'people', '/usuarios'],
        ['Recursos', $totalRecursos, 'box-seam', '/recursos'],
        ['Reservas', $totalReservas, 'calendar-check', '/reservas'],
        ['Reservas pendientes', $reservasPendientes, 'inbox', '/reservas?estado=' . Cistep::PENDIENTE],
    ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $value, $icon, $url]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="col-6 col-xl-3">
            <?php echo $__env->make('partials.dashboard-card', compact('label', 'value', 'icon', 'url'), array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>

<div class="actions mb-3">
    <a href="/usuarios" class="btn btn-navy"><i class="bi bi-person-gear"></i> Usuarios y roles</a>
    <a href="/configuracion" class="btn btn-outline-secondary"><i class="bi bi-sliders"></i> Configuración</a>
    <a href="/actividad" class="btn btn-outline-secondary"><i class="bi bi-journal-text"></i> Registro de actividad</a>
</div>

<?php if($recursosSinTecnico->isNotEmpty()): ?>
    <div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle"></i>
        Hay <a href="/recursos?estado=disponible&amp;sin_tecnico=1"><strong><?php echo e($recursosSinTecnico->count()); ?></strong> recurso(s) disponible(s) sin técnico asignado</a>
        (<?php echo e($recursosSinTecnico->pluck('name')->take(4)->implode(', ')); ?><?php echo e($recursosSinTecnico->count() > 4 ? '…' : ''); ?>).
        Cualquier técnico puede tomarlos al editarlos; hasta entonces nadie revisa sus solicitudes.
    </div>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\cistep-reservas\resources\views/dashboard-admin.blade.php ENDPATH**/ ?>