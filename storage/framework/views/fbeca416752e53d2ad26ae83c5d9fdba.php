<?php $__env->startSection('content'); ?>

<div class="page-head"><div><h3>Pago de la solicitud</h3><p>Un solo pago cubre todos los recursos y fechas de la solicitud.</p></div></div>

<?php if(session('error')): ?>
    <div class="alert alert-danger"><?php echo e(session('error')); ?></div>
<?php endif; ?>

<div class="row justify-content-center">

    <div class="col-lg-6 col-xl-5">
        <div class="panel text-center">

            <?php $breakdown = $payment->resourceBreakdown() ?>
            <div class="text-start border rounded-3 p-3 mb-3">
                <div class="fw-semibold mb-2" style="color:#1B3A57;">Detalle de la solicitud</div>
                <?php $__currentLoopData = $breakdown; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="d-flex justify-content-between align-items-center small py-1 border-bottom gap-2">
                        <span><i class="bi bi-box-seam me-1"></i><?php echo e($row['resource']->name); ?><?php if($row['dates'] > 1): ?> <span class="text-muted">· <?php echo e($row['dates']); ?> fechas</span><?php endif; ?></span>
                        <span><?php echo e($row['amount'] > 0 ? 'Bs. ' . number_format($row['amount'], 2) : 'Gratuito'); ?></span>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <div class="d-flex justify-content-between mt-2 fw-bold"><span>Total a pagar</span><span>Bs. <?php echo e(number_format($payment->amount, 2)); ?></span></div>
                <div class="small text-muted mt-1">Voucher: <?php echo e($payment->voucher_code); ?></div>
                <?php echo $__env->make('partials.payment-actor', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </div>

            <span class="badge-soft <?php echo e(\App\Support\Cistep::paymentSoft($payment->status)); ?> mb-3 d-inline-block">
                <?php echo e($payment->status_label); ?>

            </span>

            <?php if($payment->review_note && in_array($payment->status, ['observado','rechazado'])): ?>
                <div class="alert alert-warning text-start small">
                    <strong>Motivo:</strong> <?php echo e($payment->review_note); ?>

                </div>
            <?php endif; ?>

            <?php if($payment->reservation->payment_deadline && ($payment->canChooseMethod() || $payment->canReceiveCash())): ?>
                <p class="small text-muted">Plazo para pagar: <?php echo e($payment->reservation->payment_deadline->format('d/m/Y H:i')); ?></p>
            <?php endif; ?>

            <?php if(session('rol') === 'externo' && $payment->canChooseMethod()): ?>
                <h5 class="fw-bold text-start">Elige cómo pagar</h5>
                <div class="row g-2">
                    <div class="col-sm-6">
                        <form action="/qr/<?php echo e($payment->id); ?>" method="GET">
                            <button type="submit" name="metodo" value="qr" class="btn btn-outline-primary w-100" <?php if(! $qrPaymentAvailable): echo 'disabled'; endif; ?>>Pagar por QR</button>
                        </form>
                    </div>
                    <div class="col-sm-6">
                        <form action="/pagos/<?php echo e($payment->id); ?>/elegir-efectivo" method="POST">
                            <?php echo csrf_field(); ?>
                            <button type="submit" class="btn btn-outline-primary w-100">Pagar en efectivo</button>
                        </form>
                        <p class="small text-muted mt-2 mb-0">El técnico registra el cobro en el CISTEP.</p>
                    </div>
                </div>

                <?php if(! $qrPaymentAvailable): ?>
                    <div class="alert alert-warning text-start small mt-3 mb-0" role="status">Pago por QR no disponible</div>
                <?php elseif(request()->query('metodo') === 'qr' || $errors->has('comprobante')): ?>
                    <section class="border-top mt-3 pt-3" aria-labelledby="titulo-pago-qr">
                        <h5 id="titulo-pago-qr" class="fw-bold">Pago por QR</h5>
                        <?php if (! ($paymentDemoMode)): ?>
                            <div class="mx-auto my-3 p-2 bg-white border rounded" style="width:fit-content;">
                                <img src="/qr-banco" alt="QR bancario del CISTEP" style="width:220px;max-width:100%;height:auto;">
                            </div>
                            <p class="small text-muted">Escanea el QR bancario para realizar la transferencia y adjunta el comprobante.</p>

                            <?php if($instructions = config('cistep.payment_instructions')): ?>
                                <div class="alert alert-light border text-start small" style="white-space:pre-line;"><?php echo e($instructions); ?></div>
                            <?php endif; ?>
                        <?php endif; ?>

                        <form action="/qr/<?php echo e($payment->id); ?>/confirmar" method="POST" enctype="multipart/form-data">
                            <?php echo csrf_field(); ?>
                            <div class="mb-3 text-start">
                                <label for="comprobante" class="form-label fw-bold small"><?php echo e($paymentDemoMode ? 'Adjunta un comprobante de prueba' : 'Adjunta tu comprobante'); ?> (JPG, PNG o PDF)</label>
                                <input type="file" id="comprobante" name="comprobante" class="form-control <?php $__errorArgs = ['comprobante'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                       accept=".jpg,.jpeg,.png,.pdf" <?php $__errorArgs = ['comprobante'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> aria-invalid="true" aria-describedby="error-comprobante" <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?> required>
                                <?php $__errorArgs = ['comprobante'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                    <div id="error-comprobante" class="invalid-feedback"><?php echo e($message); ?></div>
                                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            </div>
                            <button type="submit" class="btn btn-custom w-100">Enviar comprobante</button>
                        </form>
                    </section>
                <?php endif; ?>
            <?php else: ?>
                <a href="/voucher/<?php echo e($payment->id); ?>" class="btn btn-custom w-100">Ver voucher</a>
            <?php endif; ?>

        </div>
    </div>

</div>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\cistep-reservas\resources\views/qr.blade.php ENDPATH**/ ?>