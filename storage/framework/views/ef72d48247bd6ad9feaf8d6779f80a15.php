<?php $__env->startSection('content'); ?>

<div class="page-head no-print">
    <h3>Voucher de pago</h3>

    <button onclick="window.print()" class="btn btn-custom">
        <i class="bi bi-printer"></i> Imprimir
    </button>
</div>

<?php if(session('success')): ?>
    <div class="alert alert-success no-print"><?php echo e(session('success')); ?></div>
<?php endif; ?>
<?php if(session('error')): ?>
    <div class="alert alert-danger no-print"><?php echo e(session('error')); ?></div>
<?php endif; ?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="panel printable" id="voucherPrintable">


            <div class="text-center mb-3">
                <h4 class="fw-bold mb-0" style="color:#1B3A57;">CISTEP - Comprobante de Pago</h4>
                <p class="text-muted small mb-0">Centro Integral de Servicios Tecnológicos de Potosí</p>
            </div>

            <hr>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0"><?php echo e($payment->voucher_code); ?></h5>
                <span class="badge-soft <?php echo e(\App\Support\Cistep::paymentSoft($payment->status)); ?>"><?php echo e($payment->status_label); ?></span>
            </div>

            <p><strong>Usuario:</strong> <?php echo e($payment->reservation->user->name); ?></p>
            <?php $breakdown = $payment->resourceBreakdown() ?>
            <p class="mb-1"><strong><?php echo e($breakdown->count() > 1 ? 'Recursos (' . $breakdown->count() . ')' : 'Recurso'); ?>:</strong></p>
            <ul class="list-unstyled small border rounded-3 p-2 mb-3">
                <?php $__currentLoopData = $breakdown; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li class="d-flex justify-content-between py-1"><span><?php echo e($row['resource']->name); ?></span><span><?php echo e($row['amount'] > 0 ? 'Bs. ' . number_format($row['amount'], 2) : 'Gratuito'); ?></span></li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
            <p><strong>Actividad:</strong> <?php echo e($payment->reservation->activity); ?></p>
            <?php
                $covered = $payment->coveredReservations()->sortBy('reservation_date')->values();
                $first = $covered->first() ?? $payment->reservation;
                $dur = $first->durationHours();
            ?>
            <p><strong><?php echo e($covered->count() > 1 ? 'Fechas (' . $covered->count() . ')' : 'Fecha'); ?>:</strong>
                <?php echo e($covered->map(fn ($r) => \Carbon\Carbon::parse($r->reservation_date)->format('d/m/Y'))->implode(', ')); ?></p>
            <p><strong>Horario:</strong> <?php echo e(substr($first->start_time,0,5)); ?> - <?php echo e(substr($first->end_time,0,5)); ?>

                <span class="text-muted">(<?php echo e(rtrim(rtrim(number_format($dur, 2), '0'), '.')); ?> h<?php echo e($covered->count() > 1 ? ' por fecha' : ''); ?>)</span></p>
            <p><strong>Monto:</strong> Bs. <?php echo e(number_format($payment->amount, 2)); ?></p>
            <?php if($payment->method_label): ?><p><strong>Método de pago:</strong> <?php echo e($payment->method_label); ?></p><?php endif; ?>
            <?php echo $__env->make('partials.payment-actor', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <p><strong>Estado del pago:</strong> <?php echo e($payment->status_label); ?></p>
            <p><strong>Fecha de emisión:</strong> <?php echo e($payment->created_at->format('d/m/Y H:i')); ?></p>

            <?php if($payment->reservation->access_code): ?>
                <p><strong>Código de acceso:</strong> <?php echo e($payment->reservation->access_code); ?></p>
            <?php endif; ?>

            <div class="text-center my-3">
                <div class="mx-auto" style="width:170px;"><?php echo str_replace('<svg ', '<svg style="width:100%;height:auto;display:block" ', \App\Support\QrCode::svg('CISTEP|VOUCHER|' . $payment->voucher_code . '|' . ($payment->reservation->access_code ?? 'PENDIENTE'))); ?></div>
                <div class="small text-muted mt-1">QR interno de identificación del voucher (no es un QR de pago).</div>
            </div>

            <?php if($payment->canReceiveCash()): ?>
                <div class="alert alert-warning mt-3 mb-0 no-print">
                    La reserva se confirmará cuando se registre la recepción del efectivo.
                    <?php if($cashCollector): ?>
                        <form action="/pagos/<?php echo e($payment->id); ?>/recibir-efectivo" method="POST" data-submit-once class="mt-2">
                            <?php echo csrf_field(); ?>
                            <button type="submit" class="btn btn-success btn-sm">Confirmar recepción de efectivo</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php elseif($payment->isAwaitingCash()): ?>
                <div class="alert alert-warning mt-3 mb-0 no-print">
                    La reserva ya no admite el registro de este cobro en efectivo.
                </div>
            <?php elseif($payment->status === 'sin_comprobante' && $payment->canChooseMethod()): ?>
                <div class="alert alert-warning mt-3 mb-0 no-print">
                    El pago está pendiente.
                    <?php if(session('rol') === 'externo'): ?> <a href="/qr/<?php echo e($payment->id); ?>">Ver opciones de pago</a>. <?php endif; ?>
                </div>
            <?php elseif($payment->status === 'en_revision'): ?>
                <div class="alert alert-warning mt-3 mb-0 no-print">
                    Tu comprobante está en revisión. La reserva se confirma cuando el pago sea validado.
                </div>
            <?php elseif(in_array($payment->status, ['observado','rechazado'])): ?>
                <div class="alert alert-danger mt-3 mb-0 no-print">
                    Comprobante <?php echo e(\App\Support\Cistep::paymentLabel($payment->status)); ?>: <?php echo e($payment->review_note); ?>

                    <?php if(session('rol') === 'externo' && $payment->canChooseMethod()): ?>
                        <br><a href="/qr/<?php echo e($payment->id); ?>">Subir un comprobante nuevo</a>
                    <?php endif; ?>
                </div>
            <?php elseif($payment->status === 'validado'): ?>
                <div class="alert alert-success mt-3 mb-0 no-print">
                    Pago validado. La reserva está confirmada.
                </div>
            <?php endif; ?>

            <?php if(session('rol') !== 'tecnico' && $payment->receipts->isNotEmpty()): ?>
                <hr class="no-print">
                <h6 class="fw-bold no-print">Historial de comprobantes</h6>
                <ul class="small mb-0 no-print">
                    <?php $__currentLoopData = $payment->receipts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $rc): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li>
                            <a href="/comprobantes/<?php echo e($rc->id); ?>" target="_blank" rel="noopener">Ver archivo</a> ·
                            <?php echo e($rc->created_at->format('d/m/Y H:i')); ?> —
                            <?php echo e(\App\Support\Cistep::paymentLabel($rc->status)); ?>

                            <?php if($rc->reviewer): ?> por <?php echo e($rc->reviewer->name); ?> (<?php echo e(optional($rc->reviewed_at)->format('d/m/Y H:i')); ?>) <?php endif; ?>
                            <?php if($rc->review_note): ?> · <?php echo e($rc->review_note); ?> <?php endif; ?>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\cistep-reservas\resources\views/voucher.blade.php ENDPATH**/ ?>