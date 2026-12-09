<?php $__env->startSection('content'); ?>

<div class="page-head"><div><h3>Usuarios y cuentas</h3><p>Crear, editar y activar o desactivar cuentas; asignar roles.</p></div></div>

<?php if(session('success')): ?>
    <div class="alert alert-success"><?php echo e(session('success')); ?></div>
<?php endif; ?>
<?php if(session('error')): ?>
    <div class="alert alert-danger"><?php echo e(session('error')); ?></div>
<?php endif; ?>
<?php if($errors->any()): ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($e); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul></div>
<?php endif; ?>

<div class="table-container">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0" style="color:#1B3A57;">Usuarios registrados</h5>

        <button class="btn btn-custom" data-bs-toggle="modal" data-bs-target="#modalCrearUsuario">
            Nuevo Usuario
        </button>
    </div>

    <table class="table table-hover align-middle">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Correo</th>
                <th>Teléfono</th>
                <th>Rol</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $users; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $user): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php
                    $rolBadge = match($user->role) {
                        'admin' => 'bg-primary',
                        'gerente' => 'bg-info text-dark',
                        'externo' => 'bg-secondary',
                        default => 'bg-success',
                    };
                ?>
                <tr>
                    <td><?php echo e($user->id); ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="avatar"><?php echo e(strtoupper(substr($user->name, 0, 1))); ?></div>
                            <?php echo e($user->name); ?>

                        </div>
                    </td>
                    <td><?php echo e($user->email); ?></td>
                    <td><?php echo e($user->phone ?: '—'); ?></td>
                    <td><span class="badge <?php echo e($rolBadge); ?>"><?php echo e(\App\Support\Cistep::ROLES[$user->role] ?? ucfirst($user->role)); ?></span></td>
                    <td>
                        <?php if($user->is_active === false): ?>
                            <span class="badge-soft muted">Desactivada</span>
                        <?php else: ?>
                            <span class="badge-soft ok">Activa</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="actions">
                            <?php if($user->id !== auth()->id()): ?>
                                <form action="/usuarios/<?php echo e($user->id); ?>/estado" method="POST">
                                    <?php echo csrf_field(); ?>
                                    <button class="btn btn-sm btn-outline-<?php echo e($user->is_active === false ? 'success' : 'warning'); ?>" title="<?php echo e($user->is_active === false ? 'Activar cuenta' : 'Desactivar cuenta'); ?>">
                                        <i class="bi bi-<?php echo e($user->is_active === false ? 'person-check' : 'person-slash'); ?>"></i>
                                        <?php echo e($user->is_active === false ? 'Activar' : 'Desactivar'); ?>

                                    </button>
                                </form>
                            <?php endif; ?>
                            <button class="btn btn-sm btn-outline-secondary"
                                    data-bs-toggle="modal" data-bs-target="#modalEditar<?php echo e($user->id); ?>">
                                <i class="bi bi-pencil"></i>
                            </button>

                            <form action="/usuarios/<?php echo e($user->id); ?>" method="POST" data-submit-once>
                                <?php echo csrf_field(); ?>
                                <?php echo method_field('DELETE'); ?>
                                <button class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>

                <div class="modal fade" id="modalEditar<?php echo e($user->id); ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form action="/usuarios/<?php echo e($user->id); ?>" method="POST">
                                <?php echo csrf_field(); ?>
                                <?php echo method_field('PUT'); ?>
                                <div class="modal-header">
                                    <h5 class="modal-title">Editar <?php echo e($user->name); ?></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <?php echo $__env->make('partials.user-form', ['user' => $user], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                                </div>
                                <div class="modal-footer">
                                    <button type="submit" class="btn btn-custom">Guardar cambios</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="7" class="text-center text-muted">No hay usuarios registrados.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="modal fade" id="modalCrearUsuario" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="/usuarios" method="POST">
                <?php echo csrf_field(); ?>
                <div class="modal-header">
                    <h5 class="modal-title">Nuevo Usuario</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <?php echo $__env->make('partials.user-form', ['user' => null], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-custom">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\cistep-reservas\resources\views/usuarios.blade.php ENDPATH**/ ?>