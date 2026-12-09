@extends('layouts.app')

@section('content')

@php
    use App\Models\Payment;
    use App\Support\Cistep;
    $rol = session('rol');
    $filterLabel = match($statusFilter) {
        'pendientes' => 'Pagos pendientes',
        Cistep::EN_REVISION => 'Comprobantes en revisión',
        Cistep::VALIDADO => 'Pagos validados · Bs. ' . number_format($payments->sum('amount'), 2),
        default => null,
    };
@endphp

<div class="page-head">
    <div>
        <h3>{{ $rol === 'gerente' ? 'Pagos y comprobantes' : 'Mis pagos' }}</h3>
        <p>{{ $rol === 'gerente' ? 'Consulta los pagos en efectivo, revisa comprobantes digitales y autoriza devoluciones.' : 'Un solo pago cubre todos los recursos de cada solicitud.' }}</p>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
@endif

@if($rol === 'externo' && ! $statusFilter)
    @php $porPagar = $payments->filter(fn ($p) => $p->canChooseMethod() || $p->canReceiveCash()); @endphp
    @if($porPagar->isNotEmpty())
        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle"></i>
            Tienes <strong>{{ $porPagar->count() }}</strong> pago(s) pendiente(s). Consulta el plazo y el estado de cada cobro.
        </div>
    @endif
@endif

<div class="table-container">
    @if($filterLabel)
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <h5 class="fw-bold mb-0">{{ $filterLabel }}</h5>
            <a href="/pagos" class="small">Ver todos los pagos</a>
        </div>
    @endif
    <div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead>
            <tr>
                <th>Voucher</th>
                <th>Reserva</th>
                @if($rol === 'gerente')<th>Usuario</th>@endif
                <th>Monto</th>
                <th>Estado del pago</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse($payments as $payment)
                @php
                    $res = $payment->reservation;
                    $cashSelected = $payment->method === Payment::CASH;
                    $cancelada = $payment->coveredReservations()->contains(fn ($r) => $r->status === Cistep::CANCELADA);
                @endphp
                <tr>
                    <td>{{ $payment->voucher_code }}</td>
                    <td>
                        @php $names = $res->allResources() @endphp
                        <div class="fw-semibold">{{ $names->first()?->name ?? '—' }}</div>
                        @if($names->count() > 1)
                            <small class="text-muted">+ {{ $names->slice(1)->pluck('name')->implode(', ') }}</small><br>
                        @endif
                        <small class="text-muted">
                            {{ \Carbon\Carbon::parse($res->reservation_date)->format('d/m/Y') }}
                            {{ substr($res->start_time,0,5) }}-{{ substr($res->end_time,0,5) }}
                            @if($res->recurrence_group_id) · grupo recurrente @endif
                        </small>
                        <br><span class="badge-soft {{ Cistep::reservationSoft($res->status) }}">{{ Cistep::reservationLabel($res->status) }}</span>
                        @if($res->payment_deadline && ($payment->canChooseMethod() || $payment->canReceiveCash()))
                            <small class="text-muted">· pagar antes del {{ $res->payment_deadline->format('d/m H:i') }}</small>
                        @endif
                    </td>
                    @if($rol === 'gerente')
                        <td>{{ $res->user->name ?? '—' }}</td>
                    @endif
                    <td>Bs. {{ number_format($payment->amount, 2) }}</td>
                    <td>
                        <span class="badge-soft {{ Cistep::paymentSoft($payment->status) }}">{{ $payment->status_label }}</span>
                        @if($payment->method_label)<br><small class="text-muted">{{ $payment->method_label }}</small>@endif
                        @if($payment->review_note && in_array($payment->status, [Cistep::OBSERVADO, Cistep::PAGO_RECHAZADO]))
                            <br><small class="text-muted">{{ $payment->review_note }}</small>
                        @endif
                        @if($payment->refund)
                            <br><span class="badge-soft muted">Devuelto Bs. {{ number_format($payment->refund->amount, 2) }}</span>
                        @endif
                    </td>
                    <td>
                        <div class="actions">
                            <a href="/voucher/{{ $payment->id }}" class="btn btn-sm {{ $rol === 'externo' && $cashSelected ? 'btn-custom' : 'btn-outline-secondary' }}">Ver voucher</a>

                            @if($payment->receipts->isNotEmpty())
                                <a href="/comprobantes/{{ $payment->receipts->first()->id }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-file-earmark-image"></i> Comprobante
                                </a>
                            @endif

                            @if($rol === 'externo' && $payment->canChooseMethod())
                                <a href="/qr/{{ $payment->id }}" class="btn btn-sm btn-custom">
                                    Ver opciones de pago
                                </a>
                            @endif

                            @if($rol === 'gerente' && $payment->status === Cistep::EN_REVISION)
                                <form action="/pagos/{{ $payment->id }}/validar" method="POST" data-submit-once>
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success">Validar</button>
                                </form>
                                <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#modalObservar{{ $payment->id }}">Observar</button>
                                <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalRechazarPago{{ $payment->id }}">Rechazar</button>
                            @endif

                            @if($rol === 'gerente' && $payment->status === Cistep::VALIDADO && $cancelada && ! $payment->refund)
                                <button class="btn btn-sm btn-outline-dark" data-bs-toggle="modal" data-bs-target="#modalDevolucion{{ $payment->id }}">Autorizar devolución</button>
                            @endif
                        </div>

                        @if($rol === 'gerente')
                            @foreach([['Observar','observar','modalObservar','Motivo de la observación (qué debe corregir el usuario)'],['Rechazar comprobante','rechazar','modalRechazarPago','Motivo del rechazo']] as [$titulo,$ruta,$modal,$ph])
                                <div class="modal fade" id="{{ $modal }}{{ $payment->id }}" tabindex="-1">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <form action="/pagos/{{ $payment->id }}/{{ $ruta }}" method="POST" data-submit-once>
                                                @csrf
                                                <div class="modal-header">
                                                    <h5 class="modal-title">{{ $titulo }} · {{ $payment->voucher_code }}</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <label class="form-label fw-bold">{{ $ph }}</label>
                                                    <textarea name="review_note" class="form-control" rows="3" required></textarea>
                                                    <small class="text-muted">El usuario podrá subir un comprobante nuevo dentro del plazo de pago.</small>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Volver</button>
                                                    <button type="submit" class="btn btn-primary">{{ $ruta === 'rechazar' ? 'Confirmar rechazo' : 'Confirmar observación' }}</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endforeach

                            <div class="modal fade" id="modalDevolucion{{ $payment->id }}" tabindex="-1">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content">
                                        <form action="/pagos/{{ $payment->id }}/devolucion" method="POST" data-submit-once>
                                            @csrf
                                            <div class="modal-header">
                                                <h5 class="modal-title">Autorizar devolución · {{ $payment->voucher_code }}</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <label class="form-label fw-bold">Monto a devolver (Bs.)</label>
                                                <input type="number" step="0.01" min="0.01" max="{{ $payment->amount }}" name="amount" class="form-control mb-3" value="{{ $payment->amount }}">
                                                <label class="form-label fw-bold">Motivo</label>
                                                <textarea name="reason" class="form-control" rows="3" required></textarea>
                                                <small class="text-muted">Quedan registrados el motivo, la fecha y quién la autorizó.</small>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Volver</button>
                                                <button class="btn btn-dark">Registrar devolución</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ $rol === 'gerente' ? 6 : 5 }}" class="text-center text-muted">{{ $statusFilter ? 'No hay pagos en esta vista.' : 'Aún no hay pagos registrados.' }}</td></tr>
            @endforelse
        </tbody>
    </table>
    </div>
</div>

@endsection
