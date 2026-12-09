<div class="mb-3">
    <label class="form-label fw-bold">Nombre</label>
    <input type="text" name="name" class="form-control" required
           value="<?php echo e(old('name', $user->name ?? '')); ?>">
</div>

<div class="mb-3">
    <label class="form-label fw-bold">Correo</label>
    <input type="email" name="email" class="form-control" required
           value="<?php echo e(old('email', $user->email ?? '')); ?>">
</div>

<div class="mb-3">
    <label class="form-label fw-bold">Teléfono / WhatsApp</label>
    <input type="text" name="phone" class="form-control" maxlength="30" placeholder="Ej: 71234567"
           value="<?php echo e(old('phone', $user->phone ?? '')); ?>">
</div>

<div class="mb-3">
    <label class="form-label fw-bold">Rol</label>
    <select name="role" class="form-select" required>
        <?php $__currentLoopData = \App\Support\Cistep::ROLES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <option value="<?php echo e($value); ?>" <?php if(old('role', $user->role ?? '') === $value): echo 'selected'; endif; ?>>
                <?php echo e($label); ?>

            </option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
</div>

<div class="mb-3">
    <label class="form-label fw-bold">
        Contraseña
        <?php if($user): ?> <span class="text-muted small">(dejar en blanco para no cambiarla)</span> <?php endif; ?>
    </label>
    <input type="password" name="password" class="form-control" <?php echo e($user ? '' : 'required'); ?> minlength="8">
</div>
<?php /**PATH C:\laragon\www\cistep-reservas\resources\views/partials/user-form.blade.php ENDPATH**/ ?>