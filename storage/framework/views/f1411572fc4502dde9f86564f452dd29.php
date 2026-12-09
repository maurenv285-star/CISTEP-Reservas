<?php $__env->startSection('content'); ?>

<?php use App\Support\Cistep; ?>

<div class="page-head"><div><h3>Estadísticas</h3><p>Ocupación, ingresos y estado de reservas y pagos.</p></div></div>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="dashboard-card p-3 text-center">
            <i class="bi bi-calendar-check-fill mb-3" style="font-size:45px; color:#1B3A57;"></i>
            <h1 class="fw-bold"><?php echo e($totalReservas); ?></h1>
            <p class="text-muted mb-0">Reservas Totales</p>
        </div>
    </div>
    <div class="col-md-3">
        <div class="dashboard-card p-3 text-center">
            <i class="bi bi-box-seam-fill mb-3" style="font-size:45px; color:#C19A6B;"></i>
            <h1 class="fw-bold"><?php echo e($recursosDisponibles); ?></h1>
            <p class="text-muted mb-0">Recursos Disponibles</p>
        </div>
    </div>
    <div class="col-md-3">
        <div class="dashboard-card p-3 text-center">
            <i class="bi bi-person-badge-fill mb-3" style="font-size:45px; color:#A67C52;"></i>
            <h1 class="fw-bold"><?php echo e($totalUsuariosExternos); ?></h1>
            <p class="text-muted mb-0">Usuarios Externos</p>
        </div>
    </div>
    <div class="col-md-3">
        <div class="dashboard-card p-3 text-center">
            <i class="bi bi-cash-coin mb-3" style="font-size:45px; color:#198754;"></i>
            <h1 class="fw-bold">Bs. <?php echo e(number_format($totalRecaudado, 2)); ?></h1>
            <p class="text-muted mb-0">Total recaudado (validado)</p>
            <?php if($totalDevuelto > 0): ?><small class="text-muted">Devuelto: Bs. <?php echo e(number_format($totalDevuelto, 2)); ?></small><?php endif; ?>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-4">
        <div class="table-container h-100">
            <h5 class="fw-bold mb-3" style="color:#1B3A57;">Reservas por estado</h5>
            <table class="table table-sm align-middle mb-0">
                <tbody>
                    <?php $__currentLoopData = Cistep::RESERVATION_STATUSES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $st => [$label, $badge]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                            <td><span class="badge-soft <?php echo e(\App\Support\Cistep::soft($badge)); ?>"><?php echo e($label); ?></span></td>
                            <td class="text-end fw-bold"><?php echo e($porEstado[$st] ?? 0); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
            <h6 class="fw-bold mt-3" style="color:#1B3A57;">Pagos por estado</h6>
            <table class="table table-sm align-middle mb-0">
                <tbody>
                    <?php $__currentLoopData = Cistep::PAYMENT_STATUSES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $st => [$label, $badge]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php if($st === 'no_aplica') continue; ?>
                        <tr>
                            <td><span class="badge-soft <?php echo e(\App\Support\Cistep::soft($badge)); ?>"><?php echo e($label); ?></span></td>
                            <td class="text-end fw-bold"><?php echo e($pagosPorEstado[$st] ?? 0); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="table-container h-100">
            <h5 class="fw-bold mb-3" style="color:#1B3A57;">Horas reservadas por semana</h5>
            <table class="table table-sm mb-3"><tbody>
                <?php $__currentLoopData = $porSemana; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $semana => $h): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr><td><?php echo e($semana); ?></td><td class="text-end fw-bold"><?php echo e($h); ?> h</td></tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody></table>
            <h5 class="fw-bold mb-3" style="color:#1B3A57;">Horas reservadas por mes</h5>
            <table class="table table-sm mb-0"><tbody>
                <?php $__currentLoopData = $porMes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $mes => $h): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr><td class="text-capitalize"><?php echo e($mes); ?></td><td class="text-end fw-bold"><?php echo e($h); ?> h</td></tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody></table>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="table-container h-100">
            <h5 class="fw-bold mb-3" style="color:#1B3A57;">Ingresos</h5>
            <h6 class="small text-muted">Por recurso</h6>
            <table class="table table-sm mb-3"><tbody>
                <?php $__empty_1 = true; $__currentLoopData = $ingresosPorRecurso; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $nombre => $total): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr><td><?php echo e($nombre); ?></td><td class="text-end fw-bold">Bs. <?php echo e(number_format($total, 2)); ?></td></tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td class="text-muted">Sin pagos validados.</td></tr>
                <?php endif; ?>
            </tbody></table>
            <h6 class="small text-muted">Por mes</h6>
            <table class="table table-sm mb-0"><tbody>
                <?php $__empty_1 = true; $__currentLoopData = $ingresosPorMes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $mes => $total): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr><td><?php echo e($mes); ?></td><td class="text-end fw-bold">Bs. <?php echo e(number_format($total, 2)); ?></td></tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td class="text-muted">Sin pagos validados.</td></tr>
                <?php endif; ?>
            </tbody></table>
        </div>
    </div>
</div>

<div class="table-container">
    <h5 class="fw-bold mb-1" style="color:#1B3A57;">Nivel de ocupación (últimos 30 días)</h5>
    <p class="small text-muted">Horas confirmadas o completadas frente a las horas de atención del recurso.</p>
    <?php $__empty_1 = true; $__currentLoopData = $ocupacion; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <div class="mb-2">
            <div class="d-flex justify-content-between small">
                <span><?php echo e($o['name']); ?></span><span><?php echo e($o['horas']); ?> h · <?php echo e($o['porcentaje']); ?>%</span>
            </div>
            <div class="progress" style="height:10px;">
                <div class="progress-bar" role="progressbar" style="width: <?php echo e($o['porcentaje']); ?>%; background:#1B3A57;"></div>
            </div>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <p class="text-muted mb-0">Sin recursos registrados.</p>
    <?php endif; ?>
</div>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\cistep-reservas\resources\views/estadisticas.blade.php ENDPATH**/ ?>