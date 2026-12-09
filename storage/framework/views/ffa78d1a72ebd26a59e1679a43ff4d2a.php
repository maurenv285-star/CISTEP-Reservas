<?php $__env->startSection('content'); ?>

<?php
    use App\Models\Payment;
    use App\Support\Cistep;
    $rol = session('rol');
    $filterLabel = match($statusFilter) {
        'pendientes' => 'Pagos pendientes',
        Cistep::EN_REVISION => 'Comprobantes en revisión',
        Cistep::VALIDADO => 'Pagos validados · Bs. ' . number_format($payments->sum('amount'), 2),
        default => null,
    };
?>

<div class="page-head">
    <div>
        <h3><?php echo e($rol === 'gerente' ? 'Pagos y comprobantes' : 'Mis pagos'); ?></h3>
        <p><?php echo e($rol === 'gerente' ? 'Consulta los pagos en efectivo, revisa comprobantes digitales y autoriza devoluciones.' : 'Un solo pago cubre todos los recursos de cada solicitud.'); ?></p>
    </div>
</div>

<?php if(session('success')): ?>
    <div class="alert alert-success"><?php echo e(session('success')); ?></div>
<?php endif; ?>
<?php if(session('error')): ?>
    <div class="alert alert-danger"><?php echo e(session('error')); ?></div>
<?php endif; ?>
<?php if($errors->any()): ?>
    <div class="alert alert-danger"><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div><?php echo e($e); ?></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
<?php endif; ?>

<?php if($rol === 'externo' && ! $statusFilter): ?>
    <?php $porPagar = $payments->filter(fn ($p) => $p->canChooseMethod() || $p->canReceiveCash()); ?>
    <?php if($porPagar->isNotEmpty()): ?>
        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle"></i>
            Tienes <strong><?php echo e($porPagar->count()); ?></strong> pago(s) pendiente(s). Consulta el plazo y el estado de cada cobro.
        </div>
    <?php endif; ?>
<?php endif; ?>

<div class="table-container">
    <?php if($filterLabel): ?>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <h5 class="fw-bold mb-0"><?php echo e($filterLabel); ?></h5>
            <a href="/pagos" class="small">Ver todos los pagos</a>
        </div>
    <?php endif; ?>
    <div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead>
            <tr>
                <th>Voucher</th>
                <th>Reserva</th>
                <?php if($rol === 'gerente'): ?><th>Usuario</th><?php endif; ?>
                <th>Monto</th>
                <th>Estado del pago</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $payments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $payment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php
                    $res = $payment->reservation;
                    $cashSelected = $payment->method === Payment::CASH;
                    $cancelada = $payment->coveredReservations()->contains(fn ($r) => $r->status === Cistep::CANCELADA);
                ?>
                <tr>
                    <td><?php echo e($payment->voucher_code); ?></td>
                    <td>
                        <?php $names = $res->allResources() ?>
                        <div class="fw-semibold"><?php echo e($names->first()?->name ?? '—'); ?></div>
                        <?php if($names->count() > 1): ?>
                            <small class="text-muted">+ <?php echo e($names->slice(1)->pluck('name')->implode(', ')); ?></small><br>
                        <?php endif; ?>
                        <small class="text-muted">
                            <?php echo e(\Carbon\Carbon::parse($res->reservation_date)->format('d/m/Y')); ?>

                            <?php echo e(substr($res->start_time,0,5)); ?>-<?php echo e(substr($res->end_time,0,5)); ?>

                            <?php if($res->recurrence_group_id): ?> · grupo recurrente <?php endif; ?>
                        </small>
                        <br><span class="badge-soft <?php echo e(Cistep::reservationSoft($res->status)); ?>"><?php echo e(Cistep::reservationLabel($res->status)); ?></span>
                        <?php if($res->payment_deadline && ($payment->canChooseMethod() || $payment->canReceiveCash())): ?>
                            <small class="text-muted">· pagar antes del <?php echo e($res->payment_deadline->format('d/m H:i')); ?></small>
                        <?php endif; ?>
                    </td>
                    <?php if($rol === 'gerente'): ?>
                        <td><?php echo e($res->user->name ?? '—'); ?></td>
                    <?php endif; ?>
                    <td>Bs. <?php echo e(number_format($payment->amount, 2)); ?></td>
                    <td>
                        <span class="badge-soft <?php echo e(Cistep::paymentSoft($payment->status)); ?>"><?php echo e($payment->status_label); ?></span>
                        <?php if($payment->method_label): ?><br><small class="text-muted"><?php echo e($payment->method_label); ?></small><?php endif; ?>
                        <?php if($payment->review_note && in_array($payment->status, [Cistep::OBSERVADO, Cistep::PAGO_RECHAZADO])): ?>
                            <br><small class="text-muted"><?php echo e($payment->review_note); ?></small>
                        <?php endif; ?>
                        <?php if($payment->refund): ?>
                            <br><span class="badge-soft muted">Devuelto Bs. <?php echo e(number_format($payment->refund->amount, 2)); ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="actions">
                            <a href="/voucher/<?php echo e($payment->id); ?>" class="btn btn-sm <?php echo e($rol === 'externo' && $cashSelected ? 'btn-custom' : 'btn-outline-secondary'); ?>">Ver voucher</a>

                            <?php if($payment->receipts->isNotEmpty()): ?>
                                <a href="/comprobantes/<?php echo e($payment->receipts->first()->id); ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-file-earmark-image"></i> Comprobante
                                </a>
                            <?php endif; ?>

                            <?php if($rol === 'externo' && $payment->canChooseMethod()): ?>
                                <a href="/qr/<?php echo e($payment->id); ?>" class="btn btn-sm btn-custom">
                                    Ver opciones de pago
                                </a>
                            <?php endif; ?>

                            <?php if($rol === 'gerente' && $payment->status === Cistep::EN_REVISION): ?>
                                <form action="/pagos/<?php echo e($payment->id); ?>/validar" method="POST" data-submit-once>
                                    <?php echo csrf_field(); ?>
                                    <button type="submit" class="btn btn-sm btn-success">Validar</button>
                                </form>
                                <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#modalObservar<?php echo e($payment->id); ?>">Observar</button>
                                <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalRechazarPago<?php echo e($payment->id); ?>">Rechazar</button>
                            <?php endif; ?>

                            <?php if($rol === 'gerente' && $payment->status === Cistep::VALIDADO && $cancelada && ! $payment->refund): ?>
                                <button class="btn btn-sm btn-outline-dark" data-bs-toggle="modal" data-bs-target="#modalDevolucion<?php echo e($payment->id); ?>">Autorizar devolución</button>
                            <?php endif; ?>
                        </div>

                        <?php if($rol === 'gerente'): ?>
                            <?php $__currentLoopData = [['Observar','observar','modalObservar','Motivo de la observación (qué debe corregir el usuario)'],['Rechazar comprobante','rechazar','modalRechazarPago','Motivo del rechazo']]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$titulo,$ruta,$modal,$ph]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <div class="modal fade" id="<?php echo e($modal); ?><?php echo e($payment->id); ?>" tabindex="-1">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <form action="/pagos/<?php echo e($payment->id); ?>/<?php echo e($ruta); ?>" method="POST" data-submit-once>
                                                <?php echo csrf_field(); ?>
                                                <div class="modal-header">
                                                    <h5 class="modal-title"><?php echo e($titulo); ?> · <?php echo e($payment->voucher_code); ?></h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <label class="form-label fw-bold"><?php echo e($ph); ?></label>
                                                    <textarea name="review_note" class="form-control" rows="3" required></textarea>
                                                    <small class="text-muted">El usuario podrá subir un comprobante nuevo dentro del plazo de pago.</small>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Volver</button>
                                                    <button type="submit" class="btn btn-primary"><?php echo e($ruta === 'rechazar' ? 'Confirmar rechazo' : 'Confirmar observación'); ?></button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                            <div class="modal fade" id="modalDevolucion<?php echo e($payment->id); ?>" tabindex="-1">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content">
                                        <form action="/pagos/<?php echo e($payment->id); ?>/devolucion" method="POST" data-submit-once>
                                            <?php echo csrf_field(); ?>
                                            <div class="modal-header">
                                                <h5 class="modal-title">Autorizar devolución · <?php echo e($payment->voucher_code); ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <label class="form-label fw-bold">Monto a devolver (Bs.)</label>
                                                <input type="number" step="0.01" min="0.01" max="<?php echo e($payment->amount); ?>" name="amount" class="form-control mb-3" value="<?php echo e($payment->amount); ?>">
                                                <label class="form-label fw-bold">Motivo</label>
                                                <textarea name="reason" class="form-control" rows="3" required></textarea>
                                                <small class="text-muted">Quedan registrados el motivo, la fecha y quién la autorizó.</small>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Volver</button>
                                                <button class="btn btn-dark">Registrar devolución</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="<?php echo e($rol === 'gerente' ? 6 : 5); ?>" class="text-center text-muted"><?php echo e($statusFilter ? 'No hay pagos en esta vista.' : 'Aún no hay pagos registrados.'); ?></td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\cistep-reservas\resources\views/pagos.blade.php ENDPATH**/ ?>