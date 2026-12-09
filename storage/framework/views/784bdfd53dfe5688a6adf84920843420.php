<?php if($actor = $payment?->confirmationActor()): ?>
    <p class="mb-2"><strong><?php echo e($payment->method === \App\Models\Payment::CASH ? 'Recibido por' : 'Validado por'); ?>:</strong> <?php echo e($actor->name); ?></p>
<?php endif; ?>
<?php /**PATH C:\laragon\www\cistep-reservas\resources\views/partials/payment-actor.blade.php ENDPATH**/ ?>