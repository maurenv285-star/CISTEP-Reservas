<a href="<?php echo e($url); ?>" class="dashboard-card stat-card h-100 text-decoration-none focus-ring">
    <div class="icon"><i class="bi bi-<?php echo e($icon); ?>" aria-hidden="true"></i></div>
    <div>
        <?php if(isset($value)): ?>
            <div class="num"><?php echo e($value); ?></div>
            <div class="lbl"><?php echo e($label); ?></div>
        <?php else: ?>
            <div class="fw-semibold text-dark"><?php echo e($label); ?></div>
        <?php endif; ?>
        <?php if(isset($hint)): ?><div class="lbl"><?php echo e($hint); ?></div><?php endif; ?>
    </div>
</a>
<?php /**PATH C:\laragon\www\cistep-reservas\resources\views/partials/dashboard-card.blade.php ENDPATH**/ ?>