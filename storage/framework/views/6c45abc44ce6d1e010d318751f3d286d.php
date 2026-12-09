
<?php
    $qrId = 'qr' . $reservation->id;
    $svg = \App\Support\QrCode::svg($reservation->qrPayload());
    $fecha = \Carbon\Carbon::parse(substr((string) $reservation->reservation_date, 0, 10))->format('d/m/Y');
?>
<div class="modal fade" id="modal-<?php echo e($qrId); ?>" tabindex="-1" aria-labelledby="title-<?php echo e($qrId); ?>" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:400px;">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title" id="title-<?php echo e($qrId); ?>"><i class="bi bi-qr-code me-1"></i> Código de acceso</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body text-center pt-2">
                <div class="mx-auto p-2 border rounded-3 bg-white d-inline-block" id="svg-<?php echo e($qrId); ?>" style="width:230px;">
                    <?php echo str_replace('<svg ', '<svg style="width:100%;height:auto;display:block" ', $svg); ?>

                </div>
                <div class="mt-3 text-start small">
                    <div class="fw-bold mb-1" style="color:#1B3A57;"><?php echo e($reservation->resourceNames(' · ')); ?></div>
                    <div><i class="bi bi-calendar3 me-1"></i><?php echo e($fecha); ?> · <?php echo e(substr($reservation->start_time, 0, 5)); ?>–<?php echo e(substr($reservation->end_time, 0, 5)); ?></div>
                    <div><i class="bi bi-hash me-1"></i>Código: <strong><?php echo e($reservation->access_code ?: 'R' . $reservation->id); ?></strong></div>
                    <?php if($reservation->allResources()->count() > 1): ?>
                        <div class="text-muted">Una sola solicitud con <?php echo e($reservation->allResources()->count()); ?> recursos.</div>
                    <?php endif; ?>
                </div>
                <div class="alert alert-light border small text-muted mt-3 mb-0 py-2">
                    QR de demostración del sistema. No es un QR bancario ni un comprobante de pago.
                </div>
            </div>
            <div class="modal-footer border-0 pt-0 justify-content-center gap-2">
                <button type="button" class="btn btn-navy btn-sm" onclick="cistepDownloadQr('svg-<?php echo e($qrId); ?>', 'qr-cistep-<?php echo e($reservation->access_code ?: $reservation->id); ?>')">
                    <i class="bi bi-download"></i> Descargar imagen (PNG)
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
<?php /**PATH C:\laragon\www\cistep-reservas\resources\views/partials/qr-modal.blade.php ENDPATH**/ ?>