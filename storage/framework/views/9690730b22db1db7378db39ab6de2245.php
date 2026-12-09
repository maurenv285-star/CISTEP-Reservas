<?php $__env->startSection('content'); ?>

<?php use App\Support\Cistep; ?>

<div class="page-head">
    <h3><?php echo e($operativo ? 'Reportes operativos' : 'Reportes'); ?></h3>
    <div class="d-flex gap-2 no-print">
        <a href="/reportes/exportar?<?php echo e(http_build_query(request()->query())); ?>" class="btn btn-outline-success btn-sm">
            <i class="bi bi-file-earmark-excel"></i> Exportar a Excel (CSV)
        </a>
        <button type="button" onclick="window.print()" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-file-earmark-pdf"></i> Imprimir / Guardar PDF
        </button>
    </div>
</div>

<p class="text-muted">
    Periodo: <strong><?php echo e($from->format('d/m/Y')); ?></strong> al <strong><?php echo e($to->format('d/m/Y')); ?></strong>
    · se cuentan las reservas cuya fecha cae en el periodo.
</p>

<div class="panel mb-3 py-3 no-print">
    <form method="GET" action="/reportes" class="row g-3 align-items-end" id="frmReporte">
        <div class="col-md-2">
            <label class="form-label fw-bold small">Periodo</label>
            <select name="periodo" id="periodo" class="form-select">
                <?php $__currentLoopData = ['dia' => 'Día', 'mes' => 'Mes', 'anio' => 'Año', 'rango' => 'Intervalo de fechas']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $v => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($v); ?>" <?php if($periodo === $v): echo 'selected'; endif; ?>><?php echo e($l); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
        <div class="col-md-2 per per-dia">
            <label class="form-label fw-bold small">Día</label>
            <input type="date" name="fecha" class="form-control" value="<?php echo e(request('fecha', $from->toDateString())); ?>">
        </div>
        <div class="col-md-2 per per-mes">
            <label class="form-label fw-bold small">Mes</label>
            <input type="month" name="mes" class="form-control" value="<?php echo e(request('mes', $from->format('Y-m'))); ?>">
        </div>
        <div class="col-md-2 per per-anio">
            <label class="form-label fw-bold small">Año</label>
            <input type="number" name="anio" min="2000" max="2100" class="form-control" value="<?php echo e(request('anio', $from->year)); ?>">
        </div>
        <div class="col-md-2 per per-rango">
            <label class="form-label fw-bold small">Desde</label>
            <input type="date" name="desde" class="form-control" value="<?php echo e(request('desde', $from->toDateString())); ?>">
        </div>
        <div class="col-md-2 per per-rango">
            <label class="form-label fw-bold small">Hasta</label>
            <input type="date" name="hasta" class="form-control" value="<?php echo e(request('hasta', $to->toDateString())); ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label fw-bold small">Recurso</label>
            <select name="recurso" class="form-select">
                <option value="">Todos</option>
                <?php $__currentLoopData = $resources; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($r->id); ?>" <?php if(request('recurso') == $r->id): echo 'selected'; endif; ?>><?php echo e($r->name); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label fw-bold small">Estado de la reserva</label>
            <select name="estado" class="form-select">
                <option value="">Todos</option>
                <?php $__currentLoopData = Cistep::RESERVATION_STATUSES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $estado => [$label]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($estado); ?>" <?php if(request('estado') === $estado): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-navy w-100">Filtrar</button>
        </div>
    </form>
</div>

<div class="row g-3 mb-4">
    <?php $__currentLoopData = [['Total de reservas', $resumen['total'], 'dark'], ['Aprobadas', $resumen['aprobadas'], 'success'], ['Rechazadas', $resumen['rechazadas'], 'danger'], ['Canceladas', $resumen['canceladas'], 'secondary']]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$t, $n, $c]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="col-6 col-md-3">
            <div class="dashboard-card p-3 text-center">
                <h3 class="fw-bold mb-0 text-<?php echo e($c); ?>"><?php echo e($n); ?></h3>
                <span class="text-muted small"><?php echo e($t); ?></span>
            </div>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>

<?php if($finanzas): ?>
<div class="row g-3 mb-4">
    <?php $__currentLoopData = [['Pagos pendientes', $finanzas['pendientes'], 'warning', false], ['Pagos validados', $finanzas['validados'], 'success', false], ['Pagos rechazados', $finanzas['rechazados'], 'danger', false]]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$t, $n, $c]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="col-6 col-md-4">
            <div class="dashboard-card p-3 text-center">
                <h3 class="fw-bold mb-0 text-<?php echo e($c); ?>"><?php echo e($n); ?></h3>
                <span class="text-muted small"><?php echo e($t); ?></span>
            </div>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<div class="table-container mb-4">
    <h5 class="fw-bold mb-3" style="color:#1B3A57;">Resumen financiero</h5>
    <table class="table table-sm mb-1">
        <tbody>
            <tr><td>Ingresos registrados <small class="text-muted">(importes generados al aprobar; aún no son dinero recibido)</small></td><td class="text-end">Bs. <?php echo e(number_format($finanzas['registrado'], 2)); ?></td></tr>
            <tr><td><strong>Total efectivamente recaudado</strong> <small class="text-muted">(solo pagos validados)</small></td><td class="text-end fw-bold">Bs. <?php echo e(number_format($finanzas['recaudado'], 2)); ?></td></tr>
            <tr><td>Devoluciones realizadas</td><td class="text-end">− Bs. <?php echo e(number_format($finanzas['devuelto'], 2)); ?></td></tr>
            <tr class="table-light"><td><strong>Recaudación neta</strong></td><td class="text-end fw-bold">Bs. <?php echo e(number_format($finanzas['neta'], 2)); ?></td></tr>
        </tbody>
    </table>
</div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="dashboard-card p-3 text-center">
            <h3 class="fw-bold mb-0"><?php echo e(number_format($horas, 1)); ?> h</h3>
            <span class="text-muted small">Horas reservadas (confirmadas y completadas)</span>
        </div>
    </div>
    <div class="col-md-8">
        <div class="panel py-2">
            <div class="small text-muted mb-1">Por estado</div>
            <?php $__empty_1 = true; $__currentLoopData = $porEstado; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $st => $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <span class="badge-soft <?php echo e(Cistep::reservationSoft($st)); ?> me-1"><?php echo e(Cistep::reservationLabel($st)); ?>: <?php echo e($n); ?></span>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <span class="text-muted small">Sin datos</span>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    (function () {
        const sel = document.getElementById('periodo');
        function sync() {
            document.querySelectorAll('.per').forEach(el => el.style.display = el.classList.contains('per-' + sel.value) ? '' : 'none');
        }
        sel.addEventListener('change', sync); sync();
    })();
</script>

<div class="table-container mb-4">
    <h5 class="fw-bold mb-3" style="color:#1B3A57;">Historial de solicitudes (<?php echo e($reservations->count()); ?>)</h4>
    <div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead>
            <tr>
                <th>Usuario</th><th>Recursos</th><th>Fecha</th><th>Horario</th><th>Horas</th>
                <?php if (! ($operativo)): ?><th>Monto</th><?php endif; ?>
                <th>Reserva</th>
                <?php if (! ($operativo)): ?><th>Pago</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $reservations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $reserva): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td><?php echo e($reserva->user->name ?? '—'); ?></td>
                    <td><?php echo e($reserva->resourceNames(', ')); ?></td>
                    <td><?php echo e(\Carbon\Carbon::parse($reserva->reservation_date)->format('d/m/Y')); ?></td>
                    <td><?php echo e(substr($reserva->start_time,0,5)); ?> - <?php echo e(substr($reserva->end_time,0,5)); ?></td>
                    <td><?php echo e(number_format($reserva->durationHours(), 2)); ?></td>
                    <?php if (! ($operativo)): ?>
                        <td><?php echo e((float) $reserva->amount > 0 ? 'Bs. ' . number_format($reserva->amount, 2) : 'Gratuito'); ?></td>
                    <?php endif; ?>
                    <td><span class="badge-soft <?php echo e(Cistep::reservationSoft($reserva->status)); ?>"><?php echo e(Cistep::reservationLabel($reserva->status)); ?></span></td>
                    <?php if (! ($operativo)): ?>
                        <?php $ps = $reserva->payment_status; ?>
                        <td><span class="badge-soft <?php echo e(Cistep::paymentSoft($ps)); ?>"><?php echo e(Cistep::paymentLabel($ps)); ?></span></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="<?php echo e($operativo ? 6 : 8); ?>" class="text-center text-muted">No hay reservas con esos filtros.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<?php if (! ($operativo)): ?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="table-container">
            <h5 class="fw-bold mb-3" style="color:#1B3A57;">Ingresos por recurso</h5>
            <table class="table table-sm">
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $ingresos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $nombre => $total): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr><td><?php echo e($nombre); ?></td><td class="text-end fw-bold">Bs. <?php echo e(number_format($total, 2)); ?></td></tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td class="text-muted text-center">Sin pagos validados.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <small class="text-muted">Solo pagos validados en el periodo.</small>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="table-container">
            <h5 class="fw-bold mb-3" style="color:#1B3A57;">Comprobantes revisados</h5>
            <?php $__empty_1 = true; $__currentLoopData = $revisados; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <div class="small border-bottom py-1">
                    <?php echo e($p->voucher_code); ?> · <span class="badge-soft <?php echo e(Cistep::paymentSoft($p->status)); ?>"><?php echo e(Cistep::paymentLabel($p->status)); ?></span>
                    <br><span class="text-muted"><?php echo e(optional($p->validatedBy)->name); ?> · <?php echo e(optional($p->validated_at)->format('d/m/Y H:i')); ?></span>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <p class="small text-muted mb-0">Aún no hay comprobantes revisados.</p>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="table-container">
            <h5 class="fw-bold mb-3" style="color:#1B3A57;">Devoluciones</h5>
            <?php $__empty_1 = true; $__currentLoopData = $devoluciones; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <div class="small border-bottom py-1">
                    Bs. <?php echo e(number_format($d->amount, 2)); ?> · <?php echo e($d->payment->voucher_code ?? ''); ?>

                    <br><span class="text-muted"><?php echo e($d->reason); ?> · <?php echo e(optional($d->authorizer)->name); ?> · <?php echo e(optional($d->authorized_at)->format('d/m/Y')); ?></span>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <p class="small text-muted mb-0">No hay devoluciones registradas.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\cistep-reservas\resources\views/reportes.blade.php ENDPATH**/ ?>