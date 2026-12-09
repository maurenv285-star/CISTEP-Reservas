
<?php $reservationService = app('App\Services\ReservationService'); ?>
<?php
    use App\Support\Cistep;
    $rid = 'det' . $reservation->id;
    $list = $reservation->allResources();
    $fecha = \Carbon\Carbon::parse(substr((string) $reservation->reservation_date, 0, 10))->format('d/m/Y');
    $pending = $reservation->status === Cistep::PENDIENTE;
    $payment = $pending ? null : $reservation->effectivePayment();
    $pagoEstado = $pending ? null : $reservation->payment_status;
    $estimate = $pending ? $reservationService->priceBreakdown($list, $reservation->start_time, $reservation->end_time) : null;
    $estimateByResource = collect($estimate['lines'] ?? [])->keyBy('id');
    $fechasGrupo = $recurrenceGroups->get($reservation->recurrence_group_id, collect());
    $detalleAgrupado = $fechasGrupo->count() > 1;
    $puedeRecibirEfectivo = $payment?->canReceiveCash() && $payment->canCollectCash(auth()->user());
?>
<div class="modal fade" id="modal-<?php echo e($rid); ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width:560px;">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Solicitud #<?php echo e($reservation->id); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <span class="badge-soft <?php echo e(Cistep::reservationSoft($reservation->status)); ?>"><?php echo e(Cistep::reservationLabel($reservation->status)); ?></span>
                    <?php if($pagoEstado): ?><span class="badge-soft <?php echo e(Cistep::paymentSoft($pagoEstado)); ?>">Pago: <?php echo e($payment?->status_label ?? Cistep::paymentLabel($pagoEstado)); ?></span><?php endif; ?>
                    <?php if($payment?->method_label): ?><span class="badge-soft muted"><?php echo e($payment->method_label); ?></span><?php endif; ?>
                    <?php if($reservation->recurrence_group_id): ?><span class="badge-soft muted">Recurrente · <?php echo e($fechasGrupo->count() ?: 1); ?> fecha(s)</span><?php endif; ?>
                </div>

                <?php if($payment?->method === \App\Models\Payment::CASH): ?>
                    <div class="border rounded-3 p-3 mb-3">
                        <div class="fw-semibold">Cobro en efectivo</div>
                        <div class="text-muted small mb-2"><?php echo e($payment->voucher_code); ?> · Bs. <?php echo e(number_format($payment->amount, 2)); ?></div>
                        <?php echo $__env->make('partials.payment-actor', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        <?php if($puedeRecibirEfectivo): ?>
                            <p class="small mb-2">
                                <?php if($payment->reservation->recurrence_group_id): ?>
                                    Al registrar el efectivo se confirmarán todas las fechas de esta solicitud que estén pendientes de pago.
                                <?php else: ?>
                                    Al registrar el efectivo se confirmará la reserva.
                                <?php endif; ?>
                            </p>
                            <form action="/pagos/<?php echo e($payment->id); ?>/recibir-efectivo" method="POST" data-submit-once class="d-flex flex-wrap gap-2">
                                <?php echo csrf_field(); ?>
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Volver</button>
                                <button type="submit" class="btn btn-success btn-sm">Confirmar recepción de efectivo</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <dl class="row small mb-3">
                    <?php if(session('rol') !== 'externo'): ?>
                        <dt class="col-4 text-muted fw-normal">Solicitante</dt>
                        <dd class="col-8"><?php echo e($reservation->user->name); ?><br><span class="text-muted"><?php echo e($reservation->user->email); ?><?php echo e($reservation->user->phone ? ' · ' . $reservation->user->phone : ''); ?></span></dd>
                    <?php endif; ?>
                    <dt class="col-4 text-muted fw-normal">Actividad</dt><dd class="col-8"><?php echo e($reservation->activity); ?></dd>
                    <?php if($reservation->description): ?><dt class="col-4 text-muted fw-normal">Observaciones</dt><dd class="col-8"><?php echo e($reservation->description); ?></dd><?php endif; ?>
                    <?php if (! ($detalleAgrupado)): ?>
                        <dt class="col-4 text-muted fw-normal">Fecha</dt><dd class="col-8"><?php echo e($fecha); ?></dd>
                        <dt class="col-4 text-muted fw-normal">Horario</dt><dd class="col-8"><?php echo e(substr($reservation->start_time, 0, 5)); ?> a <?php echo e(substr($reservation->end_time, 0, 5)); ?> h</dd>
                        <?php if($fechasGrupo->count() > 1): ?>
                            <dt class="col-4 text-muted fw-normal">Fechas del grupo</dt>
                            <dd class="col-8"><?php echo e($fechasGrupo->map(fn ($item) => $item->startsAt()->format('d/m'))->implode(' · ')); ?></dd>
                        <?php endif; ?>
                    <?php endif; ?>
                </dl>

                <?php if($detalleAgrupado): ?>
                    <h6 class="fw-bold">Fechas de la solicitud</h6>
                    <ul class="list-group list-group-flush small mb-3">
                        <?php $__currentLoopData = $fechasGrupo; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li class="list-group-item px-0">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                    <span><strong><?php echo e($item->startsAt()->format('d/m/Y')); ?></strong> · <?php echo e($item->startsAt()->format('H:i')); ?> – <?php echo e($item->endsAt()->format('H:i')); ?></span>
                                    <span class="badge-soft <?php echo e(Cistep::reservationSoft($item->status)); ?>"><?php echo e(Cistep::reservationLabel($item->status)); ?></span>
                                </div>
                                <?php if($item->cancel_reason || $item->rejected_reason): ?>
                                    <div class="text-muted"><?php echo e($item->cancel_reason ?? $item->rejected_reason); ?></div>
                                <?php endif; ?>
                                <div class="d-flex flex-wrap gap-2">
                                    <?php if($item->access_code && $item->status === Cistep::CONFIRMADA): ?>
                                        <button type="button" class="btn btn-link btn-sm px-0" data-bs-toggle="modal" data-bs-target="#modal-qr<?php echo e($item->id); ?>">Ver QR de acceso</button>
                                    <?php endif; ?>
                                    <?php if(in_array(session('rol'), ['externo', 'tecnico', 'gerente'], true) && in_array($item->status, [Cistep::PENDIENTE, Cistep::APROBADA_PAGO, Cistep::CONFIRMADA], true)): ?>
                                        <button type="button" class="btn btn-link btn-sm px-0" data-bs-toggle="modal" data-bs-target="#modalCancelar<?php echo e($item->id); ?>">Cancelar fecha</button>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                <?php endif; ?>

                <h6 class="fw-bold" style="color:#1B3A57;">Recursos solicitados (<?php echo e($list->count()); ?>)</h6>
                <ul class="list-unstyled mb-3">
                    <?php $__currentLoopData = $list; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $res): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
                            $amount = $pending ? ($estimateByResource[$res->id]['amount'] ?? 0) : $res->pivot?->amount;
                            $rate = $res->pivot?->hourly_rate ?? $res->hourly_rate;
                        ?>
                        <li class="d-flex align-items-center gap-2 py-2 border-bottom">
                            <img src="<?php echo e($res->coverUrl()); ?>" alt="" width="44" height="44" class="rounded" style="object-fit:cover;">
                            <div class="flex-grow-1">
                                <div class="fw-semibold"><?php echo e($res->name); ?></div>
                                <div class="small text-muted"><?php echo e((float) $rate <= 0 ? 'Gratuito' : 'Bs. ' . number_format($rate, 2) . ' / h'); ?></div>
                            </div>
                            <div class="text-end small">
                                <?php if((float) $amount > 0): ?> <strong>Bs. <?php echo e(number_format($amount, 2)); ?></strong>
                                <?php else: ?> Gratuito <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-muted"><?php echo e($pending ? 'Costo estimado' : 'Costo'); ?> <?php echo e($detalleAgrupado ? 'del ' . $fecha : 'de esta fecha'); ?></span>
                    <strong>
                        <?php $total = $estimate['total'] ?? (float) $reservation->amount; ?>
                        <?php echo e($total > 0 ? 'Bs. ' . number_format($total, 2) : 'Gratuito'); ?>

                    </strong>
                </div>
                <?php if($payment?->method !== \App\Models\Payment::CASH): ?>
                    <?php echo $__env->make('partials.payment-actor', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <?php endif; ?>
            </div>
            <?php if (! ($puedeRecibirEfectivo)): ?>
            <div class="modal-footer">
                <?php if(session('rol') === 'externo' && $payment): ?>
                    <?php if($payment->method === \App\Models\Payment::CASH): ?>
                        <a href="/voucher/<?php echo e($payment->id); ?>" class="btn btn-custom btn-sm">Ver voucher</a>
                    <?php elseif($payment->canChooseMethod()): ?>
                        <a href="/qr/<?php echo e($payment->id); ?>" class="btn btn-custom btn-sm">Elegir método de pago</a>
                    <?php endif; ?>
                <?php endif; ?>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php /**PATH C:\laragon\www\cistep-reservas\resources\views/partials/request-modal.blade.php ENDPATH**/ ?>