<?php $__env->startSection('content'); ?>
<div class="page-head">
    <div>
        <h3>Configuración general</h3>
        <p>Parámetros de operación del sistema. Los cambios se aplican de inmediato.</p>
    </div>
</div>

<?php if(session('success')): ?><div class="alert alert-success"><?php echo e(session('success')); ?></div><?php endif; ?>
<?php if($errors->any()): ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($e); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul></div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-8">
        <form action="/configuracion" method="POST" class="panel">
            <?php echo csrf_field(); ?>
            <?php echo method_field('PUT'); ?>
            <div class="row g-3">
                <?php $__currentLoopData = $fields; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php [$cfgKey, $type, $label, $help] = $f ?>
                    <div class="<?php echo e($type === 'text' ? 'col-12' : 'col-md-6'); ?>">
                        <?php if($type === 'bool'): ?>
                            <div class="form-check form-switch mt-4">
                                <input class="form-check-input" type="checkbox" role="switch" name="<?php echo e($key); ?>" id="f_<?php echo e($key); ?>" value="1" <?php if(old($key, $values[$key])): echo 'checked'; endif; ?>>
                                <label class="form-check-label" for="f_<?php echo e($key); ?>"><?php echo e($label); ?></label>
                            </div>
                        <?php elseif($type === 'text'): ?>
                            <label class="form-label fw-semibold" for="f_<?php echo e($key); ?>"><?php echo e($label); ?></label>
                            <textarea class="form-control" rows="3" maxlength="1500" name="<?php echo e($key); ?>" id="f_<?php echo e($key); ?>"><?php echo e(old($key, $values[$key])); ?></textarea>
                        <?php else: ?>
                            <label class="form-label fw-semibold" for="f_<?php echo e($key); ?>"><?php echo e($label); ?></label>
                            <input class="form-control" name="<?php echo e($key); ?>" id="f_<?php echo e($key); ?>"
                                   type="<?php echo e($type === 'time' ? 'time' : ($type === 'int' ? 'number' : 'text')); ?>"
                                   value="<?php echo e(old($key, $values[$key])); ?>">
                        <?php endif; ?>
                        <?php if($help): ?><div class="form-text"><?php echo e($help); ?></div><?php endif; ?>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
            <div class="mt-4"><button class="btn btn-custom"><i class="bi bi-check2"></i> Guardar configuración</button></div>
        </form>
    </div>

    <div class="col-lg-4">
        <div class="panel mb-3">
            <h6 class="fw-bold" style="color:#1B3A57;">Estado del sistema</h6>
            <dl class="mb-0 small">
                <?php $__currentLoopData = $system; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <dt class="text-muted fw-normal"><?php echo e($k); ?></dt><dd class="fw-semibold"><?php echo e($v); ?></dd>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </dl>
        </div>
        <div class="panel">
            <h6 class="fw-bold" style="color:#1B3A57;">Cuentas y recursos</h6>
            <ul class="list-unstyled mb-0">
                <?php $__currentLoopData = $counts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li class="d-flex justify-content-between py-1 border-bottom"><span><?php echo e($k); ?></span><strong><?php echo e($v); ?></strong></li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\cistep-reservas\resources\views/configuracion.blade.php ENDPATH**/ ?>