<?php $__env->startSection('content'); ?>

<?php
    use App\Support\Cistep;
    use Carbon\Carbon;
    $rol = session('rol');
    $q = fn (array $extra = []) => http_build_query(array_filter(array_merge(request()->except(['page']), $extra), fn ($v) => $v !== null && $v !== ''));
    $paso = ['dia' => '1 day', 'semana' => '1 week', 'mes' => '1 month', 'agenda' => '30 days'][$vista];
    $prev = $fecha->copy()->sub($paso)->toDateString();
    $next = $fecha->copy()->add($paso)->toDateString();
    $porDia = $events->groupBy('date');
    $leyenda = [
        Cistep::PENDIENTE => 'Pendiente', Cistep::APROBADA_PAGO => 'Aprobada, pago pendiente',
        Cistep::CONFIRMADA => 'Confirmada', Cistep::COMPLETADA => 'Completada',
        'mantenimiento' => 'Mantenimiento', 'bloqueo' => 'Bloqueado',
    ];
    $titulo = match($vista) {
        'dia' => $fecha->translatedFormat('l d \d\e F Y'),
        'semana' => $desde->translatedFormat('d M') . ' – ' . $hasta->translatedFormat('d M Y'),
        'mes' => $fecha->translatedFormat('F Y'),
        default => 'Próximos 30 días desde ' . $fecha->format('d/m/Y'),
    };
?>

<style>
    .cal-chip { display:block; border-radius:6px; padding:2px 6px; margin-bottom:3px; font-size:.72rem; color:#fff; line-height:1.25; }
    .cal-chip.dark-text { color:#212529; }
    .cal-cell { min-height:105px; vertical-align:top; background:#fff; }
    .cal-cell.out { background:#f4f5f7; opacity:.7; }
    .cal-cell.today { outline:2px solid #C19A6B; outline-offset:-2px; }
    .cal-dot { display:inline-block; width:12px; height:12px; border-radius:3px; margin-right:4px; vertical-align:middle; }
    .day-grid td, .day-grid th { font-size:.8rem; }
</style>

<div class="page-head">
    <div><h3>Calendario</h3><p>Disponibilidad, reservas<?php echo e($rol === 'tecnico' ? ', mantenimientos y bloqueos' : ''); ?> por recurso.</p></div>
</div>

<?php if(session('success')): ?><div class="alert alert-success"><?php echo e(session('success')); ?></div><?php endif; ?>
<?php if(session('error')): ?><div class="alert alert-danger"><?php echo e(session('error')); ?></div><?php endif; ?>
<?php if($errors->any()): ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($e); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul></div>
<?php endif; ?>


<div class="panel mb-3 py-2">
    <form method="GET" action="/calendario" class="row g-2 align-items-end">
        <input type="hidden" name="vista" value="<?php echo e($vista); ?>">
        <input type="hidden" name="fecha" value="<?php echo e($fecha->toDateString()); ?>">

        <div class="col-md-3">
            <label class="form-label small fw-bold mb-1">Laboratorio / recurso</label>
            <select name="recurso" class="form-select form-select-sm">
                <option value="">Todos</option>
                <?php $__currentLoopData = $allResources; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($r->id); ?>" <?php if(request('recurso') == $r->id): echo 'selected'; endif; ?>><?php echo e($r->name); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-bold mb-1">Tipo</label>
            <select name="tipo" class="form-select form-select-sm">
                <option value="">Todos</option>
                <?php $__currentLoopData = ['laboratorio' => 'Laboratorio', 'sala' => 'Sala', 'equipo' => 'Equipo']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $v => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($v); ?>" <?php if(request('tipo') === $v): echo 'selected'; endif; ?>><?php echo e($l); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-bold mb-1">Estado</label>
            <select name="estado" class="form-select form-select-sm">
                <option value="">Todos los vigentes</option>
                <?php $__currentLoopData = $leyenda; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $v => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($v); ?>" <?php if(request('estado') === $v): echo 'selected'; endif; ?>><?php echo e($l); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <?php $__currentLoopData = [Cistep::CANCELADA, Cistep::RECHAZADA, Cistep::EXPIRADA]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($v); ?>" <?php if(request('estado') === $v): echo 'selected'; endif; ?>><?php echo e(Cistep::reservationLabel($v)); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
        <?php if($technicians->isNotEmpty()): ?>
            <div class="col-md-2">
                <label class="form-label small fw-bold mb-1">Técnico responsable</label>
                <select name="tecnico" class="form-select form-select-sm">
                    <option value="">Todos</option>
                    <?php $__currentLoopData = $technicians; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($t->id); ?>" <?php if(request('tecnico') == $t->id): echo 'selected'; endif; ?>><?php echo e($t->name); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
        <?php endif; ?>
        <div class="col-md-1">
            <label class="form-label small fw-bold mb-1">Desde</label>
            <input type="time" name="desde_hora" class="form-control form-control-sm" value="<?php echo e(request('desde_hora')); ?>">
        </div>
        <div class="col-md-1">
            <label class="form-label small fw-bold mb-1">Hasta</label>
            <input type="time" name="hasta_hora" class="form-control form-control-sm" value="<?php echo e(request('hasta_hora')); ?>">
        </div>
        <div class="col-md-1 d-flex gap-1">
            <button class="btn btn-navy btn-sm w-100">Filtrar</button>
        </div>
    </form>
</div>


<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div class="btn-group">
        <?php $__currentLoopData = ['dia' => 'Día', 'semana' => 'Semana', 'mes' => 'Mes', 'agenda' => 'Agenda']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $v => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <a href="/calendario?<?php echo e($q(['vista' => $v])); ?>" class="btn btn-sm <?php echo e($vista === $v ? 'btn-navy' : 'btn-outline-secondary'); ?>"><?php echo e($l); ?></a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>

    <div class="d-flex align-items-center gap-2">
        <a href="/calendario?<?php echo e($q(['fecha' => $prev])); ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-chevron-left"></i> Anterior</a>
        <strong class="text-capitalize" style="min-width:200px; text-align:center;"><?php echo e($titulo); ?></strong>
        <a href="/calendario?<?php echo e($q(['fecha' => $next])); ?>" class="btn btn-sm btn-outline-secondary">Siguiente <i class="bi bi-chevron-right"></i></a>
        <a href="/calendario?<?php echo e($q(['fecha' => now()->toDateString()])); ?>" class="btn btn-sm btn-outline-primary">Hoy</a>
    </div>
</div>

<div class="mb-3 small">
    <?php $__currentLoopData = $leyenda; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <span class="me-3"><span class="cal-dot" style="background:<?php echo e(Cistep::calendarColor($k)); ?>"></span><?php echo e($l); ?></span>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>

<div class="row g-4">
<div class="<?php echo e($rol === 'tecnico' ? 'col-xl-9' : 'col-12'); ?>">
<div class="table-container">

    <?php if($vista === 'dia'): ?>
        
        <?php $dia = $fecha->toDateString(); $horas = range(7, 21); ?>
        <div class="table-responsive">
        <table class="table table-bordered day-grid mb-0">
            <thead>
                <tr>
                    <th style="width:70px;">Hora</th>
                    <?php $__currentLoopData = $resources; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><th><?php echo e($r->name); ?></th><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tr>
            </thead>
            <tbody>
                <?php $__currentLoopData = $horas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $h): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php $ini = sprintf('%02d:00', $h); $fin = sprintf('%02d:00', $h + 1); ?>
                    <tr>
                        <td class="text-muted"><?php echo e($ini); ?></td>
                        <?php $__currentLoopData = $resources; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <td>
                                <?php $__currentLoopData = ($porDia[$dia] ?? collect())->where('resource_id', $r->id); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php if($e['start'] < $fin && $e['end'] > $ini): ?>
                                        <span class="cal-chip <?php echo e(in_array($e['kind'], ['pendiente']) ? 'dark-text' : ''); ?>" style="background:<?php echo e($e['color']); ?>" title="<?php echo e($e['title']); ?>">
                                            <?php echo e($e['start']); ?>-<?php echo e($e['end']); ?> <?php echo e($e['label']); ?>

                                        </span>
                                    <?php endif; ?>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </td>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
        </div>

    <?php elseif($vista === 'semana'): ?>
        
        <div class="table-responsive">
        <table class="table table-bordered mb-0" style="table-layout:fixed; min-width:900px;">
            <thead>
                <tr>
                    <?php for($d = $desde->copy(); $d->lte($hasta); $d->addDay()): ?>
                        <th class="text-center text-capitalize"><?php echo e($d->translatedFormat('D d/m')); ?></th>
                    <?php endfor; ?>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <?php for($d = $desde->copy(); $d->lte($hasta); $d->addDay()): ?>
                        <?php $k = $d->toDateString(); ?>
                        <td class="cal-cell <?php echo e($d->isToday() ? 'today' : ''); ?>">
                            <?php $__currentLoopData = $porDia[$k] ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <span class="cal-chip <?php echo e($e['kind'] === 'pendiente' ? 'dark-text' : ''); ?>" style="background:<?php echo e($e['color']); ?>" title="<?php echo e($e['title']); ?>">
                                    <strong><?php echo e($e['start']); ?>-<?php echo e($e['end']); ?></strong> <?php echo e($e['resource']); ?><br><?php echo e($e['label']); ?>

                                </span>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </td>
                    <?php endfor; ?>
                </tr>
            </tbody>
        </table>
        </div>

    <?php elseif($vista === 'mes'): ?>
        
        <div class="table-responsive">
        <table class="table table-bordered mb-0" style="table-layout:fixed; min-width:900px;">
            <thead>
                <tr><?php $__currentLoopData = ['Lun','Mar','Mié','Jue','Vie','Sáb','Dom']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><th class="text-center"><?php echo e($n); ?></th><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></tr>
            </thead>
            <tbody>
                <?php for($d = $desde->copy(); $d->lte($hasta); ): ?>
                    <tr>
                        <?php for($i = 0; $i < 7; $i++, $d->addDay()): ?>
                            <?php $k = $d->toDateString(); $lista = $porDia[$k] ?? collect(); ?>
                            <td class="cal-cell <?php echo e($d->month !== $fecha->month ? 'out' : ''); ?> <?php echo e($d->isToday() ? 'today' : ''); ?>">
                                <div class="small fw-bold mb-1">
                                    <a href="/calendario?<?php echo e($q(['vista' => 'dia', 'fecha' => $k])); ?>" class="text-decoration-none"><?php echo e($d->day); ?></a>
                                </div>
                                <?php $__currentLoopData = $lista->take(3); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <span class="cal-chip <?php echo e($e['kind'] === 'pendiente' ? 'dark-text' : ''); ?>" style="background:<?php echo e($e['color']); ?>" title="<?php echo e($e['resource']); ?> · <?php echo e($e['title']); ?>">
                                        <?php echo e($e['start']); ?> <?php echo e(\Illuminate\Support\Str::limit($e['resource'], 14)); ?>

                                    </span>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                <?php if($lista->count() > 3): ?>
                                    <a href="/calendario?<?php echo e($q(['vista' => 'dia', 'fecha' => $k])); ?>" class="small">+<?php echo e($lista->count() - 3); ?> más</a>
                                <?php endif; ?>
                            </td>
                        <?php endfor; ?>
                    </tr>
                <?php endfor; ?>
            </tbody>
        </table>
        </div>

    <?php else: ?>
        
        <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Fecha</th><th>Horario</th><th>Recurso</th><th>Detalle</th><th>Estado</th></tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $events; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><?php echo e(Carbon::parse($e['date'])->translatedFormat('D d/m/Y')); ?></td>
                        <td><?php echo e($e['start']); ?> - <?php echo e($e['end']); ?></td>
                        <td><?php echo e($e['resource']); ?></td>
                        <td><?php echo e($e['title']); ?></td>
                        <td><span class="badge-soft" style="background:<?php echo e($e['color']); ?>; color:#fff; <?php echo e($e['kind'] === 'pendiente' ? 'color:#212529' : ''); ?>"><?php echo e($e['label']); ?></span></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="5" class="text-center text-muted">No hay reservas ni bloqueos en este periodo.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>

    <?php if($resources->isEmpty()): ?>
        <p class="text-muted mt-3 mb-0">No hay recursos que coincidan con los filtros<?php echo e($rol === 'tecnico' ? ' (o aún no tienes laboratorios asignados)' : ''); ?>.</p>
    <?php endif; ?>
</div>
</div>


<?php if($rol === 'tecnico'): ?>
<div class="col-xl-3">
    <div class="table-container mb-4">
        <h5 class="fw-bold mb-3" style="color:#1B3A57;">Bloquear horario</h5>
        <form method="POST" action="/bloqueos">
            <?php echo csrf_field(); ?>
            <div class="mb-2">
                <label class="small fw-bold">Recurso</label>
                <select name="resource_id" class="form-select form-select-sm" required>
                    <?php $__currentLoopData = $allResources; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($r->id); ?>"><?php echo e($r->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <div class="mb-2">
                <label class="small fw-bold">Tipo</label>
                <select name="type" class="form-select form-select-sm">
                    <option value="mantenimiento">Mantenimiento</option>
                    <option value="bloqueo">Cierre / uso interno</option>
                </select>
            </div>
            <div class="mb-2">
                <label class="small fw-bold">Fecha</label>
                <input type="date" name="block_date" class="form-control form-control-sm" min="<?php echo e(now()->toDateString()); ?>" required>
            </div>
            <div class="row mb-2">
                <div class="col-6"><label class="small fw-bold">Inicio</label><input type="time" name="start_time" class="form-control form-control-sm" required></div>
                <div class="col-6"><label class="small fw-bold">Fin</label><input type="time" name="end_time" class="form-control form-control-sm" required></div>
            </div>
            <div class="mb-3">
                <label class="small fw-bold">Motivo</label>
                <input type="text" name="reason" class="form-control form-control-sm" maxlength="500">
            </div>
            <button class="btn btn-navy btn-sm w-100" <?php if($allResources->isEmpty()): echo 'disabled'; endif; ?>>Bloquear horario</button>
        </form>
    </div>

    <div class="table-container">
        <h6 class="fw-bold" style="color:#1B3A57;">Bloqueos vigentes</h6>
        <?php $__empty_1 = true; $__currentLoopData = $manageBlocks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <div class="border rounded p-2 mb-2 small">
                <strong><?php echo e($b->resource->name); ?></strong><br>
                <?php echo e($b->block_date->format('d/m/Y')); ?> · <?php echo e(substr($b->start_time, 0, 5)); ?>–<?php echo e(substr($b->end_time, 0, 5)); ?><br>
                <span class="text-muted"><?php echo e($b->type === 'mantenimiento' ? 'Mantenimiento' : 'Cierre'); ?><?php echo e($b->reason ? ': ' . $b->reason : ''); ?></span>
                <form action="/bloqueos/<?php echo e($b->id); ?>" method="POST" class="mt-1" data-submit-once>
                    <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                    <button class="btn btn-outline-danger btn-sm py-0">Quitar</button>
                </form>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <p class="small text-muted mb-0">No hay bloqueos programados.</p>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>
</div>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\cistep-reservas\resources\views/calendario.blade.php ENDPATH**/ ?>