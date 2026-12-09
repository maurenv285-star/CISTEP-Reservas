<?php $__env->startSection('content'); ?>

<?php
    use App\Support\Cistep;
    $rol = session('rol');
    $titulo = match($rol) {
        'externo' => 'Mis reservas',
        'tecnico' => 'Solicitudes de reserva',
        default => 'Reservas',
    };
    $subtitulo = match($rol) {
        'externo' => 'Reserva uno o varios recursos en una sola solicitud y sigue su estado.',
        'tecnico' => 'Solicitudes que incluyen alguno de tus recursos. La aprobación y el rechazo abarcan toda la solicitud.',
        default => 'Consulta de reservas del sistema.',
    };
    $tituloLista = match($statusFilter) {
        Cistep::PENDIENTE => 'Solicitudes pendientes de aprobación',
        Cistep::APROBADA_PAGO => 'Solicitudes aprobadas con pago pendiente',
        Cistep::CONFIRMADA => 'Solicitudes confirmadas',
        default => $rol === 'externo' ? 'Mis solicitudes' : 'Solicitudes registradas',
    };
    $cols = $rol === 'externo' ? 5 : 6;
?>

<div class="page-head">
    <div><h3><?php echo e($titulo); ?></h3><p><?php echo e($subtitulo); ?></p></div>
</div>

<?php if(session('success')): ?><div class="alert alert-success"><?php echo e(session('success')); ?></div><?php endif; ?>
<?php if(session('error')): ?><div class="alert alert-danger"><?php echo e(session('error')); ?></div><?php endif; ?>
<?php if($errors->any()): ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($error); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul></div>
<?php endif; ?>

<div class="row g-4">

    <?php if($rol === 'externo'): ?>
    <div class="col-xl-5">
        <div class="panel">
            <h5 class="fw-bold mb-3" style="color:#1B3A57;">Nueva reserva</h5>

            <form method="POST" action="/reservas" id="form_reserva" data-submit-once>
                <?php echo csrf_field(); ?>

                <label class="fw-semibold mb-1">Recursos <span class="text-muted fw-normal">(elige uno o varios)</span></label>
                <?php if($resources->isEmpty()): ?>
                    <div class="alert alert-light border small">No hay recursos disponibles por ahora.</div>
                <?php endif; ?>
                <div class="d-flex flex-column gap-2 mb-2" style="max-height:340px;overflow-y:auto;">
                    <?php $__currentLoopData = $resources; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $resource): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <label class="res-option d-flex align-items-center gap-2 border rounded-3 p-2 bg-white" style="cursor:pointer;">
                            <input type="checkbox" class="form-check-input m-0 flex-none" name="resource_ids[]" value="<?php echo e($resource->id); ?>"
                                   data-name="<?php echo e($resource->name); ?>" data-rate="<?php echo e($resource->hourly_rate); ?>"
                                   data-open="<?php echo e(substr($resource->opening_time, 0, 5)); ?>" data-close="<?php echo e(substr($resource->closing_time, 0, 5)); ?>"
                                   data-img="<?php echo e($resource->coverUrl()); ?>"
                                   <?php if(in_array($resource->id, array_map('intval', old('resource_ids', request('recurso') ? [request('recurso')] : [])))): echo 'checked'; endif; ?>>
                            <img src="<?php echo e($resource->coverUrl()); ?>" alt="" width="52" height="52" class="rounded" style="object-fit:cover;">
                            <span class="flex-grow-1">
                                <span class="d-block fw-semibold"><?php echo e($resource->name); ?></span>
                                <span class="d-block small text-muted">
                                    <?php echo e($resource->isFree() ? 'Gratuito' : 'Bs. ' . number_format($resource->hourly_rate, 2) . ' / h'); ?>

                                    · <?php echo e(substr($resource->opening_time, 0, 5)); ?>–<?php echo e(substr($resource->closing_time, 0, 5)); ?>

                                </span>
                            </span>
                            <a href="/recursos/<?php echo e($resource->id); ?>" class="small" target="_blank" rel="noopener" title="Ver ficha del recurso" onclick="event.stopPropagation()"><i class="bi bi-box-arrow-up-right"></i></a>
                        </label>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <div class="small text-muted mb-3" id="sel_count">Ningún recurso seleccionado.</div>

                <div class="mb-3">
                    <label class="fw-semibold mb-1">Tipo de reserva</label>
                    <select name="reservation_type" id="reservation_type" class="form-select" required>
                        <option value="unica" <?php if(old('reservation_type') === 'unica'): echo 'selected'; endif; ?>>Reserva única</option>
                        <option value="recurrente" <?php if(old('reservation_type') === 'recurrente'): echo 'selected'; endif; ?>>Reserva recurrente (varios días)</option>
                    </select>
                </div>

                <div id="reserva_unica">
                    <div class="mb-3">
                        <label class="fw-semibold mb-1">Fecha</label>
                        <input type="date" name="reservation_date" id="reservation_date" class="form-control" min="<?php echo e(now()->toDateString()); ?>" value="<?php echo e(old('reservation_date')); ?>">
                    </div>
                </div>

                <div id="reserva_recurrente" style="display:none;">
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="fw-semibold mb-1">Fecha inicio</label>
                            <input type="date" name="start_date" class="form-control" min="<?php echo e(now()->toDateString()); ?>" value="<?php echo e(old('start_date')); ?>">
                        </div>
                        <div class="col-6 mb-3">
                            <label class="fw-semibold mb-1">Fecha fin</label>
                            <input type="date" name="end_date" class="form-control" min="<?php echo e(now()->toDateString()); ?>" value="<?php echo e(old('end_date')); ?>">
                        </div>
                    </div>
                    <label class="fw-semibold mb-1">Días de la semana</label>
                    <div class="row mb-2">
                        <?php $__currentLoopData = Cistep::days(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $num => $dia): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="col-6"><label><input type="checkbox" name="days[]" value="<?php echo e($num); ?>" <?php if(in_array($num, old('days', []))): echo 'checked'; endif; ?>> <?php echo e($dia); ?></label></div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary mb-3" id="btn_generar"><i class="bi bi-calendar-plus"></i> Generar fechas con estos días</button>
                    <p id="error_generar" class="alert alert-danger py-2 small" role="alert" hidden></p>

                    <div class="border rounded p-2 mb-2" id="occ_box">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-semibold small">Fechas solicitadas (<span id="occ_count">0</span>)</span>
                            <div class="d-flex gap-1">
                                <input type="date" id="occ_add" class="form-control form-control-sm" min="<?php echo e(now()->toDateString()); ?>" style="width:150px;">
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="occ_add_btn">Agregar</button>
                            </div>
                        </div>
                        <div id="occ_list" class="small"></div>
                        <div id="occ_hidden"></div>
                    </div>
                    <p class="small text-muted">Cada fecha se valida contra todos los recursos elegidos; si alguno está ocupado o en mantenimiento se indica cuál y esa fecha no se envía.</p>
                </div>

                <div class="row">
                    <div class="col-6 mb-3"><label class="fw-semibold mb-1">Hora inicio</label>
                        <input type="time" name="start_time" id="start_time" class="form-control" required value="<?php echo e(old('start_time')); ?>"></div>
                    <div class="col-6 mb-3"><label class="fw-semibold mb-1">Hora fin</label>
                        <input type="time" name="end_time" id="end_time" class="form-control" required value="<?php echo e(old('end_time')); ?>"></div>
                </div>

                <div class="border rounded-3 p-3 mb-3 bg-light" id="summary" style="display:none;">
                    <div class="fw-semibold mb-2" style="color:#1B3A57;">Costo estimado</div>
                    <div id="summary_lines" class="small"></div>
                    <div id="summary_total" class="fw-bold mt-2"></div>
                    <div id="summary_msg" class="small mt-2"></div>
                </div>

                <div class="mb-3">
                    <label class="fw-semibold mb-1">Actividad</label>
                    <input type="text" name="activity" class="form-control" placeholder="Ej: Práctica de redes" required value="<?php echo e(old('activity')); ?>">
                </div>
                <div class="mb-3">
                    <label class="fw-semibold mb-1">Observaciones</label>
                    <textarea name="description" class="form-control" rows="2"><?php echo e(old('description')); ?></textarea>
                </div>

                <p id="error_solicitud" class="alert alert-danger py-2 small" role="alert" hidden></p>
                <button class="btn btn-custom w-100"><i class="bi bi-send-check me-1"></i> Enviar solicitud</button>
            </form>

            <hr>
            <p class="small text-muted mb-0">
                El costo final se fija al aprobar la solicitud. Si tiene costo, podrás elegir cómo pagar desde el detalle de la reserva.
                <a href="/calendario">Ver disponibilidad</a>.
            </p>
        </div>
    </div>
    <?php endif; ?>

    <div class="<?php echo e($rol === 'externo' ? 'col-xl-7' : 'col-12'); ?>">
        <div class="table-container">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <h5 class="fw-bold mb-0" style="color:#1B3A57;"><?php echo e($tituloLista); ?></h5>
                <?php if($statusFilter): ?><a href="/reservas" class="small">Ver todas las solicitudes</a><?php endif; ?>
            </div>
            <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <?php if($rol !== 'externo'): ?><th>Solicitante</th><?php endif; ?>
                        <th>Recursos</th>
                        <th>Fecha y horario</th>
                        <th>Costo</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $requestRows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $reservation): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php
                        $payment = $reservation->effectivePayment();
                        $list = $reservation->allResources();
                        $first = $list->first();
                        $group = $recurrenceGroups->get($reservation->recurrence_group_id, collect());
                        $grouped = $group->count() > 1;
                        $puedeCancelar = in_array($reservation->status, [Cistep::PENDIENTE, Cistep::APROBADA_PAGO, Cistep::CONFIRMADA], true)
                            && in_array($rol, ['externo', 'tecnico', 'gerente'], true);
                        $accAprobar = $rol === 'tecnico' && $reservation->status === Cistep::PENDIENTE;
                        $confirmedDates = ($group->isNotEmpty() ? $group : collect([$reservation]))->where('status', Cistep::CONFIRMADA);
                        $showWhatsApp = $confirmedDates->isNotEmpty() && in_array($rol, ['tecnico', 'gerente'], true);
                        $wa = $showWhatsApp ? $reservation->whatsappUrl($confirmedDates) : null;
                        $verQr = $reservation->access_code && $reservation->status === Cistep::CONFIRMADA;
                        $fecha = \Carbon\Carbon::parse(substr((string) $reservation->reservation_date, 0, 10))->format('d/m/Y');
                    ?>
                    <tr>
                        <?php if($rol !== 'externo'): ?>
                            <td>
                                <div class="fw-semibold"><?php echo e($reservation->user->name); ?></div>
                                <?php if($reservation->user->phone): ?><small class="text-muted"><?php echo e($reservation->user->phone); ?></small><?php endif; ?>
                            </td>
                        <?php endif; ?>
                        <td style="min-width:190px;">
                            <div class="d-flex align-items-center gap-2">
                                <?php if($first): ?><img src="<?php echo e($first->coverUrl()); ?>" alt="" width="40" height="40" class="rounded" style="object-fit:cover;"><?php endif; ?>
                                <div>
                                    <div class="fw-semibold"><?php echo e($first?->name ?? '—'); ?></div>
                                    <?php if($list->count() > 1): ?>
                                        <a href="#" class="small" data-bs-toggle="modal" data-bs-target="#modal-det<?php echo e($reservation->id); ?>">+ <?php echo e($list->count() - 1); ?> recurso(s) más</a>
                                    <?php else: ?>
                                        <small class="text-muted"><?php echo e(\Illuminate\Support\Str::limit($reservation->activity, 34)); ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php if($reservation->recurrence_group_id): ?>
                                <span class="badge-soft muted mt-1 d-inline-block">Recurrente · <?php echo e($group->count()); ?> <?php echo e($group->count() === 1 ? 'fecha' : 'fechas'); ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="text-nowrap">
                            <?php if($grouped): ?>
                                <?php echo e($group->first()->startsAt()->format('d/m/Y')); ?> al <?php echo e($group->last()->startsAt()->format('d/m/Y')); ?>

                                <br><small class="text-muted"><?php echo e($group->map(fn ($date) => $date->startsAt()->format('H:i') . ' – ' . $date->endsAt()->format('H:i'))->unique()->implode(' · ')); ?></small>
                            <?php else: ?>
                                <?php echo e($fecha); ?><br><small class="text-muted"><?php echo e(substr($reservation->start_time,0,5)); ?> – <?php echo e(substr($reservation->end_time,0,5)); ?></small>
                            <?php endif; ?>
                        </td>
                        <td class="text-nowrap">
                            <?php $amount = $grouped ? $group->sum('amount') : (float) $reservation->amount; ?>
                            <?php if($reservation->status === Cistep::PENDIENTE): ?>
                                <small class="text-muted">al aprobar</small>
                            <?php elseif($amount <= 0): ?>
                                Gratuito
                            <?php else: ?>
                                Bs. <?php echo e(number_format($amount, 2)); ?>

                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($grouped && $group->pluck('status')->unique()->count() > 1): ?>
                                <div class="d-flex flex-wrap gap-1">
                                    <?php $__currentLoopData = $group->countBy('status'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status => $count): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <span class="badge-soft <?php echo e(Cistep::reservationSoft($status)); ?>"><?php echo e($count); ?> · <?php echo e(Cistep::reservationLabel($status)); ?></span>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </div>
                            <?php else: ?>
                                <span class="badge-soft <?php echo e(Cistep::reservationSoft($reservation->status)); ?>"><?php echo e(Cistep::reservationLabel($reservation->status)); ?></span>
                            <?php endif; ?>
                            <?php if($reservation->status === Cistep::PENDIENTE && $reservation->review_deadline): ?>
                                <br><small class="text-muted">Se libera el <?php echo e($reservation->review_deadline->format('d/m H:i')); ?></small>
                            <?php endif; ?>
                            <?php if($reservation->status === Cistep::APROBADA_PAGO && $reservation->payment_deadline): ?>
                                <br><small class="text-muted">Pagar antes del <?php echo e($reservation->payment_deadline->format('d/m H:i')); ?></small>
                            <?php endif; ?>
                            <?php if($reservation->status === Cistep::RECHAZADA && $reservation->rejected_reason): ?>
                                <br><small class="text-muted"><?php echo e($reservation->rejected_reason); ?></small>
                            <?php endif; ?>
                            <?php if($reservation->status === Cistep::CANCELADA && $reservation->cancel_reason): ?>
                                <br><small class="text-muted"><?php echo e($reservation->cancel_reason); ?></small>
                            <?php endif; ?>
                            <div class="mt-1"><?php if(in_array($reservation->status, [Cistep::PENDIENTE, Cistep::RECHAZADA, Cistep::CANCELADA, Cistep::EXPIRADA]) && ! $payment): ?>
                                
                            <?php else: ?>
                                <?php $ps = $reservation->payment_status; ?>
                                <span class="badge-soft <?php echo e(Cistep::paymentSoft($ps)); ?>">Pago: <?php echo e($payment?->status_label ?? Cistep::paymentLabel($ps)); ?></span>
                                <?php if($payment && in_array($ps, [Cistep::OBSERVADO, Cistep::PAGO_RECHAZADO]) && $payment->review_note): ?>
                                    <br><small class="text-muted"><?php echo e($payment->review_note); ?></small>
                                <?php endif; ?>
                            <?php endif; ?></div>
                        </td>
                        <td>
                            <div class="actions">
                                <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modal-det<?php echo e($reservation->id); ?>" title="Ver detalle de la solicitud">
                                    <i class="bi bi-eye"></i> Detalle
                                </button>

                                <?php if($accAprobar): ?>
                                    <form action="/reservas/<?php echo e($reservation->id); ?>/aprobar" method="POST" data-submit-once>
                                        <?php echo csrf_field(); ?>
                                        <button type="submit" class="btn btn-success btn-sm">
                                            <i class="bi bi-check-circle"></i> Aprobar
                                        </button>
                                    </form>
                                    <button class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#modalRechazar<?php echo e($reservation->id); ?>">
                                        <i class="bi bi-x-circle"></i> Rechazar
                                    </button>
                                <?php endif; ?>

                                <?php if($verQr && ! $grouped): ?>
                                    <button class="btn btn-sm btn-navy" data-bs-toggle="modal" data-bs-target="#modal-qr<?php echo e($reservation->id); ?>">
                                        <i class="bi bi-qr-code"></i> Ver QR de acceso
                                    </button>
                                <?php endif; ?>

                                <?php if($puedeCancelar && ! $grouped): ?>
                                    <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#modalCancelar<?php echo e($reservation->id); ?>">
                                        <i class="bi bi-slash-circle"></i> Cancelar
                                    </button>
                                <?php endif; ?>

                                <?php if($wa): ?>
                                    <a href="<?php echo e($wa); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success" title="Abre WhatsApp para revisar y enviar el mensaje"><i class="bi bi-whatsapp" aria-hidden="true"></i> WhatsApp</a>
                                <?php elseif($showWhatsApp): ?>
                                    <span class="small text-muted">El solicitante no tiene un número de WhatsApp registrado</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="<?php echo e($cols); ?>" class="text-center text-muted py-4">No hay reservas para mostrar.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>
</div>


<?php $__currentLoopData = $requestRows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $reservation): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <?php echo $__env->make('partials.request-modal', ['reservation' => $reservation], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <?php if($rol === 'tecnico' && $reservation->status === Cistep::PENDIENTE): ?>
        <div class="modal fade" id="modalRechazar<?php echo e($reservation->id); ?>" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered" style="max-width:480px;">
                <div class="modal-content">
                    <form action="/reservas/<?php echo e($reservation->id); ?>/rechazar" method="POST" data-submit-once>
                        <?php echo csrf_field(); ?>
                        <div class="modal-header"><h5 class="modal-title">Rechazar solicitud</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                        <div class="modal-body">
                            <p class="small text-muted mb-2"><?php echo e($reservation->resourceNames(' · ')); ?></p>
                            <?php if($reservation->recurrence_group_id): ?>
                                <p class="small">Se rechazarán todas las fechas pendientes de la solicitud.</p>
                            <?php endif; ?>
                            <label class="form-label fw-semibold">Motivo (opcional)</label>
                            <textarea name="rejected_reason" class="form-control" rows="3" placeholder="Ej: el laboratorio ya tiene mantenimiento programado ese día"></textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Volver</button>
                            <button type="submit" class="btn btn-danger">Confirmar rechazo</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

<?php $__currentLoopData = $reservations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $reservation): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <?php if($reservation->access_code && $reservation->status === Cistep::CONFIRMADA): ?>
        <?php echo $__env->make('partials.qr-modal', ['reservation' => $reservation], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php endif; ?>

    <?php if(in_array($reservation->status, [Cistep::PENDIENTE, Cistep::APROBADA_PAGO, Cistep::CONFIRMADA], true) && in_array($rol, ['externo', 'tecnico', 'gerente'], true)): ?>
        <div class="modal fade" id="modalCancelar<?php echo e($reservation->id); ?>" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered" style="max-width:480px;">
                <div class="modal-content">
                    <form action="/reservas/<?php echo e($reservation->id); ?>/cancelar" method="POST" data-submit-once>
                        <?php echo csrf_field(); ?>
                        <div class="modal-header"><h5 class="modal-title">Cancelar reserva</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                        <div class="modal-body">
                            <p class="small text-muted">
                                <?php echo e($reservation->resourceNames(' · ')); ?> · <?php echo e(\Carbon\Carbon::parse(substr((string) $reservation->reservation_date, 0, 10))->format('d/m/Y')); ?>

                                <?php echo e(substr($reservation->start_time,0,5)); ?>-<?php echo e(substr($reservation->end_time,0,5)); ?>

                            </p>
                            <?php if($reservation->recurrence_group_id): ?>
                                <p class="small">Solo se cancelará la fecha indicada.</p>
                            <?php endif; ?>
                            <?php if($rol === 'externo' && $reservation->status !== Cistep::PENDIENTE): ?>
                                <div class="alert alert-warning small">Solo puedes cancelar hasta <?php echo e(config('cistep.cancel_min_hours')); ?> horas antes del inicio. Las devoluciones las autoriza el gerente.</div>
                            <?php endif; ?>
                            <label class="form-label fw-semibold">Motivo <?php echo e($rol === 'externo' ? '(opcional)' : '(obligatorio, se avisa al usuario)'); ?></label>
                            <textarea name="cancel_reason" class="form-control" rows="3" <?php echo e($rol === 'externo' ? '' : 'required'); ?>></textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Volver</button>
                            <button type="submit" class="btn btn-danger">Confirmar cancelación</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

<?php if($rol === 'externo'): ?>
<?php $__env->startPush('scripts'); ?>
<script>
(function () {
    const form = document.getElementById('form_reserva');
    if (!form) return;
    const csrf = form.querySelector('input[name=_token]').value;
    const tipo = document.getElementById('reservation_type');
    const ini = document.getElementById('start_time');
    const fin = document.getElementById('end_time');
    const single = document.getElementById('reservation_date');
    const checks = () => [...form.querySelectorAll('input[name="resource_ids[]"]')];
    const chosen = () => checks().filter(c => c.checked);
    const list = document.getElementById('occ_list');
    const hidden = document.getElementById('occ_hidden');
    const sumBox = document.getElementById('summary');
    const sumLines = document.getElementById('summary_lines');
    const sumTotal = document.getElementById('summary_total');
    const sumMsg = document.getElementById('summary_msg');
    const generationError = document.getElementById('error_generar');
    const requestError = document.getElementById('error_solicitud');
    const dayNames = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
    let dates = [], rows = [], timer = null;

    const mins = t => { const [h, m] = t.split(':'); return parseInt(h) * 60 + parseInt(m); };
    const esc = t => { const e = document.createElement('div'); e.textContent = t ?? ''; return e.innerHTML; };
    const money = n => n > 0 ? 'Bs. ' + n.toFixed(2) : 'Gratuito';
    const fmtDate = d => { const [y, m, dd] = d.split('-'); return dayNames[new Date(+y, +m - 1, +dd).getDay()] + ' ' + dd + '/' + m + '/' + y; };

    function toggleTipo() {
        document.getElementById('reserva_unica').style.display = tipo.value === 'unica' ? 'block' : 'none';
        document.getElementById('reserva_recurrente').style.display = tipo.value === 'recurrente' ? 'block' : 'none';
        refresh();
    }

    function renderDates() {
        document.getElementById('occ_count').textContent = dates.length;
        list.innerHTML = ''; hidden.innerHTML = '';
        if (!dates.length) list.innerHTML = '<span class="text-muted">Aún no hay fechas.</span>';
        dates.forEach(d => {
            const r = rows.find(x => x.date === d);
            const div = document.createElement('div');
            div.className = 'd-flex justify-content-between align-items-start border-bottom py-1 gap-2';
            let badge = '';
            if (r) {
                badge = r.ok
                    ? ' <span class="badge-soft ok">Disponible</span>'
                    : ' <span class="badge-soft bad">Conflicto</span><div class="text-danger">' + esc(r.reason) + '</div>';
                if (r.ok) { const h = document.createElement('input'); h.type = 'hidden'; h.name = 'dates[]'; h.value = d; hidden.appendChild(h); }
            }
            div.innerHTML = '<span>' + fmtDate(d) + badge + '</span><button type="button" class="btn btn-sm btn-link text-danger p-0" data-rm="' + d + '" title="Quitar fecha"><i class="bi bi-x-circle"></i></button>';
            list.appendChild(div);
        });
        list.querySelectorAll('[data-rm]').forEach(b => b.addEventListener('click', () => {
            dates = dates.filter(x => x !== b.dataset.rm); rows = rows.filter(x => x.date !== b.dataset.rm); refresh();
        }));
    }

    function localSummary() {
        const sel = chosen();
        document.getElementById('sel_count').textContent = sel.length
            ? sel.length + ' recurso(s) seleccionado(s): ' + sel.map(c => c.dataset.name).join(', ')
            : 'Ningún recurso seleccionado.';
        checks().forEach(c => c.closest('.res-option').style.borderColor = c.checked ? '#C19A6B' : '');
        return sel;
    }

    function refresh() {
        requestError.hidden = true;
        clearTimeout(timer);
        const sel = localSummary();
        const datesToCheck = tipo.value === 'unica' ? (single.value ? [single.value] : []) : dates;
        const okTimes = ini.value && fin.value && mins(fin.value) > mins(ini.value);

        if (tipo.value === 'recurrente') renderDates();

        if (!sel.length || !okTimes) {
            sumBox.style.display = sel.length ? 'block' : 'none';
            sumLines.innerHTML = ''; sumTotal.textContent = ''; sumMsg.textContent = sel.length ? 'Elige la hora de inicio y de fin para calcular el costo.' : '';
            return;
        }
        // Estimación inmediata (se confirma con el servidor).
        const horas = (mins(fin.value) - mins(ini.value)) / 60;
        sumBox.style.display = 'block';
        sumLines.innerHTML = sel.map(c => '<div class="d-flex justify-content-between"><span>' + esc(c.dataset.name) + '</span><span>' + money(horas * parseFloat(c.dataset.rate)) + '</span></div>').join('');
        const perDate = sel.reduce((a, c) => a + horas * parseFloat(c.dataset.rate), 0);
        sumTotal.textContent = 'Estimado por fecha: ' + money(perDate) + ' (' + horas.toFixed(2) + ' h)';
        sumMsg.textContent = '';
        if (!datesToCheck.length) { return; }

        timer = setTimeout(async () => {
            try {
                const res = await fetch('/reservas/previsualizar', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify({ resource_ids: sel.map(c => c.value), dates: datesToCheck, start_time: ini.value, end_time: fin.value }),
                });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const data = await res.json();
                rows = data.rows;
                sumLines.innerHTML = data.lines.map(l => '<div class="d-flex justify-content-between"><span>' + esc(l.name) + '</span><span>' + money(l.amount) + '</span></div>').join('');
                sumTotal.textContent = 'Total estimado: ' + money(data.total) + (datesToCheck.length > 1 ? ' (' + data.available + ' fecha(s) disponible(s))' : '');
                if (tipo.value === 'recurrente') {
                    renderDates();
                    sumMsg.innerHTML = data.conflicts ? '<span class="text-danger">' + data.conflicts + ' fecha(s) con conflicto no se enviarán.</span>' : '';
                } else {
                    const r = rows[0];
                    sumMsg.innerHTML = r && !r.ok ? '<span class="text-danger"><i class="bi bi-exclamation-triangle"></i> ' + esc(r.reason) + '</span>'
                                                  : '<span class="text-success"><i class="bi bi-check-circle"></i> Todos los recursos están disponibles.</span>';
                }
            } catch (e) { sumMsg.textContent = 'No se pudo validar ahora; se validará al enviar.'; }
        }, 250);
    }

    function addDate(d) { if (!d || dates.includes(d)) return; dates.push(d); dates.sort(); refresh(); }
    document.getElementById('occ_add_btn').addEventListener('click', () => { const el = document.getElementById('occ_add'); addDate(el.value); el.value = ''; });
    document.getElementById('btn_generar').addEventListener('click', () => {
        const a = form.querySelector('[name=start_date]').value, b = form.querySelector('[name=end_date]').value;
        const days = [...form.querySelectorAll('[name="days[]"]:checked')].map(x => parseInt(x.value));
        if (!a || !b || !days.length) {
            generationError.hidden = false;
            generationError.textContent = 'Elige fecha de inicio, fecha de fin y al menos un día de la semana.';
            return;
        }
        generationError.hidden = true;
        const cur = new Date(a + 'T00:00:00'), end = new Date(b + 'T00:00:00'); let n = 0;
        while (cur <= end && n < 400) {
            if (days.includes(cur.getDay())) {
                const iso = cur.getFullYear() + '-' + String(cur.getMonth() + 1).padStart(2, '0') + '-' + String(cur.getDate()).padStart(2, '0');
                if (!dates.includes(iso)) dates.push(iso);
            }
            cur.setDate(cur.getDate() + 1); n++;
        }
        dates.sort(); refresh();
    });

    form.addEventListener('submit', event => {
        let message = '';
        if (!chosen().length) {
            message = 'Selecciona al menos un recurso.';
        } else if (tipo.value === 'recurrente' && !hidden.querySelector('input')) {
            message = 'Agrega al menos una fecha disponible a la lista antes de enviar.';
        }

        if (message) {
            event.preventDefault();
            requestError.hidden = false;
            requestError.textContent = message;
        }
    });

    tipo.addEventListener('change', toggleTipo);
    [ini, fin, single].forEach(el => el.addEventListener('input', refresh));
    checks().forEach(c => c.addEventListener('change', refresh));
    toggleTipo();
})();
</script>
<?php $__env->stopPush(); ?>
<?php endif; ?>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\cistep-reservas\resources\views/reservas.blade.php ENDPATH**/ ?>