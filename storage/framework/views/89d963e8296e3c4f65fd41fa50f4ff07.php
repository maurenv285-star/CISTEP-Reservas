<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CISTEP - Sistema de Reservas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/css/cistep.css?v=4">
</head>
<body>

<!-- SIDEBAR -->
<?php
    $rol = session('rol');
    $menu = [
        'admin'   => [['/dashboard-admin','speedometer2','Inicio'],['/usuarios','people','Usuarios y cuentas'],['/configuracion','sliders','Configuración'],['/recursos','box-seam','Recursos (consulta)'],['/reservas','calendar-check','Reservas (consulta)'],['/calendario','calendar-week','Calendario'],['/reportes','file-earmark-text','Reportes'],['/estadisticas','bar-chart-line','Estadísticas'],['/actividad','journal-text','Registro de actividad']],
        'tecnico' => [['/dashboard-tecnico','speedometer2','Inicio'],['/reservas','calendar-check','Solicitudes'],['/recursos','box-seam','Recursos'],['/calendario','calendar-week','Calendario y bloqueos'],['/reportes','file-earmark-text','Reportes operativos']],
        'gerente' => [['/dashboard-gerente','speedometer2','Inicio'],['/pagos','credit-card','Pagos y comprobantes'],['/reservas','calendar-check','Reservas'],['/recursos','box-seam','Recursos'],['/calendario','calendar-week','Calendario'],['/reportes','file-earmark-text','Reportes'],['/estadisticas','bar-chart-line','Estadísticas'],['/actividad','journal-text','Registro de actividad']],
        'externo' => [['/dashboard-externo','speedometer2','Inicio'],['/recursos','box-seam','Recursos y tarifas'],['/reservas','calendar-plus','Mis reservas'],['/calendario','calendar-week','Calendario'],['/pagos','credit-card','Mis pagos']],
    ];
?>
<div class="sidebar">
    <div class="logo"><i class="bi bi-building"></i> CIS<span>TEP</span></div>
    <div class="menu-title">Navegación</div>
    <?php $__currentLoopData = ($menu[$rol] ?? []); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$url, $icon, $label]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <a href="<?php echo e($url); ?>" class="<?php echo e(request()->is(ltrim($url, '/') . '*') ? 'active' : ''); ?>">
            <i class="bi bi-<?php echo e($icon); ?>"></i> <?php echo e($label); ?>

        </a>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <form action="/logout" method="POST">
        <?php echo csrf_field(); ?>
        <button type="submit"><i class="bi bi-box-arrow-left"></i> Cerrar sesión</button>
    </form>
</div>

<!-- MAIN -->

<div class="main-content">

    <!-- TOPBAR -->

    <div class="topbar">

        <div>
            <h4 class="fw-bold mb-0" style="color:#1B3A57;">
                CISTEP
            </h4>

            <small class="text-muted">
                Centro Integral de Servicios Tecnológicos de Potosí
            </small>
        </div>

        <div class="user-box">

            <?php if(auth()->guard()->check()): ?>
                <div class="dropdown me-2">
                    <button class="btn btn-light position-relative" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-bell-fill" style="color:#1B3A57;"></i>
                        <?php if(auth()->user()->unreadNotifications->count() > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                <?php echo e(auth()->user()->unreadNotifications->count()); ?>

                            </span>
                        <?php endif; ?>
                    </button>

                    <div class="dropdown-menu dropdown-menu-end p-2" style="width:320px; max-height:400px; overflow-y:auto;">
                        <div class="d-flex justify-content-between align-items-center px-2 mb-2">
                            <strong>Notificaciones</strong>
                            <?php if(auth()->user()->unreadNotifications->count() > 0): ?>
                                <form action="/notificaciones/marcar-leidas" method="POST">
                                    <?php echo csrf_field(); ?>
                                    <button class="btn btn-link btn-sm p-0">Marcar todas leídas</button>
                                </form>
                            <?php endif; ?>
                        </div>

                        <?php $__empty_1 = true; $__currentLoopData = auth()->user()->notifications->take(8); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $notif): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <a href="/notificaciones/<?php echo e($notif->id); ?>/ir"
                               class="dropdown-item small py-2 <?php echo e($notif->read_at ? '' : 'bg-light fw-bold'); ?>"
                               style="white-space:normal; border-radius:8px;">
                                <?php echo e($notif->data['title']); ?>

                                <br>
                                <span class="text-muted fw-normal"><?php echo e($notif->data['message']); ?></span>
                                <br>
                                <span class="text-muted fw-normal" style="font-size:11px;">
                                    <?php echo e($notif->created_at->diffForHumans()); ?>

                                </span>
                            </a>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <p class="text-muted small text-center py-3 mb-0">Sin notificaciones.</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="avatar">
                <?php echo e(strtoupper(substr(session('rol'),0,1))); ?>

            </div>

            <div>
                <strong><?php echo e(session('user_name', 'Usuario')); ?></strong>
                <br>
                <small class="text-muted">
                    <?php echo e(ucfirst(session('rol'))); ?>

                </small>
            </div>

        </div>

    </div>

    <?php echo $__env->yieldContent('content'); ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (event.defaultPrevented || !form.matches('form[data-submit-once]')) return;
    if (form.hasAttribute('data-submitting')) {
        event.preventDefault();
        return;
    }
    form.setAttribute('data-submitting', '');
    if (event.submitter) {
        event.submitter.setAttribute('data-locked-submit', '');
        event.submitter.disabled = true;
    }
});

window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        document.querySelectorAll('form[data-submitting]').forEach(form => form.removeAttribute('data-submitting'));
        document.querySelectorAll('[data-locked-submit]').forEach(button => {
            button.disabled = false;
            button.removeAttribute('data-locked-submit');
        });
    }
});

/* Descarga un QR (SVG en pantalla) como imagen PNG. Sin librerías ni Internet. */
function cistepDownloadQr(containerId, filename) {
    var svg = document.querySelector('#' + containerId + ' svg');
    if (!svg) return;
    var xml = new XMLSerializer().serializeToString(svg);
    var img = new Image();
    img.onload = function () {
        var size = 640, c = document.createElement('canvas');
        c.width = size; c.height = size;
        var ctx = c.getContext('2d');
        ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, size, size);
        ctx.imageSmoothingEnabled = false;
        ctx.drawImage(img, 0, 0, size, size);
        var a = document.createElement('a');
        a.download = filename + '.png';
        a.href = c.toDataURL('image/png');
        document.body.appendChild(a); a.click(); a.remove();
    };
    img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(xml);
}
</script>
<?php echo $__env->yieldPushContent('scripts'); ?>

</body>
</html>
<?php /**PATH C:\laragon\www\cistep-reservas\resources\views/layouts/app.blade.php ENDPATH**/ ?>