<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Acceso al Sistema CISTEP</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

    <style>
        body{
            background: linear-gradient(135deg, #1B3A57, #F5F5F5);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            font-family: 'Segoe UI', sans-serif;
        }

        .login-box{
            width: 420px;
            background: white;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 6px 25px rgba(0,0,0,0.25);
        }

        .login-box h2{
            color: #1B3A57;
            font-weight: bold;
        }

        .btn-custom{
            background-color: #C19A6B;
            border: none;
            color: white;
            font-weight: bold;
        }

        .btn-custom:hover{
            background-color: #A67C52;
        }
    </style>
</head>
<body>

<div class="login-box">

    <div class="text-center mb-4">
        <h2>
            <i class="bi bi-lock-fill me-2"></i>
            CISTEP
        </h2>

        <p class="text-muted">
            Sistema Web de Gestión de Reservas
        </p>
    </div>

    <?php if($errors->any()): ?>
        <div class="alert alert-danger py-2">
            <?php echo e($errors->first()); ?>

        </div>
    <?php endif; ?>

    <?php if(session('error')): ?>
        <div class="alert alert-warning py-2">
            <?php echo e(session('error')); ?>

        </div>
    <?php endif; ?>

    <form method="POST" action="/login">
        <?php echo csrf_field(); ?>

        <div class="mb-3">
            <label class="fw-bold">
                Correo electrónico
            </label>

            <input
                type="email"
                name="email"
                class="form-control <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                value="<?php echo e(old('email')); ?>"
                placeholder="ejemplo@correo.com"
                required
                autofocus>
        </div>

        <div class="mb-3">
            <label class="fw-bold">
                Contraseña
            </label>

            <input
                type="password"
                name="password"
                class="form-control"
                placeholder="********"
                required>
        </div>

        <button type="submit" class="btn btn-custom w-100">
            Iniciar Sesión
        </button>

    </form>

    <p class="text-muted small mt-3 mb-0 text-center">
        Usuarios de prueba (seeder): tecnico@cistep.com / admin@cistep.com /
        gerente@cistep.com / externo@cistep.com — contraseña: <code>12345678</code>
    </p>

</div>

</body>
</html>
<?php /**PATH C:\laragon\www\cistep-reservas\resources\views/login.blade.php ENDPATH**/ ?>