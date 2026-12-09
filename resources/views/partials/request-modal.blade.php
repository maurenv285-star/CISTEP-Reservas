{{-- Detalle de una solicitud: solicitante, recursos con costo por recurso, fechas y estados. --}}
@inject('reservationService', 'App\Services\ReservationService')
@php
    use App\Support\Cistep;
    $rid = 'det' . $reservation->id;
    $list = $reservation->allResources();
    $fecha = \Carbon\Carbon::parse(substr((string) $reservation->reservation_date, 0, 10))->format('d/m/Y');
    $pending = $reservation->status === Cistep::PENDIENTE;
    $payment = $pending ? null : $reservation->effectivePayment();
    $pagoEstado = $pending ? null : $reservation->payment_status;
    $estimate = $pending ? $reservationService->priceBreakdown($list, $reservation->start_time, $reservation->end_time) : null;
    $estimateByResource = collect($estimate['lines'] ?? [])->keyBy('id');
    $fechasGrupo = $recurrenceGroups->get($reservation->recurrence_group_id, collect());
    $detalleAgrupado = $fechasGrupo->count() > 1;
    $puedeRecibirEfectivo = $payment?->canReceiveCash() && $payment->canCollectCash(auth()->user());
@endphp
<div class="modal fade" id="modal-{{ $rid }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width:560px;">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Solicitud #{{ $reservation->id }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <span class="badge-soft {{ Cistep::reservationSoft($reservation->status) }}">{{ Cistep::reservationLabel($reservation->status) }}</span>
                    @if($pagoEstado)<span class="badge-soft {{ Cistep::paymentSoft($pagoEstado) }}">Pago: {{ $payment?->status_label ?? Cistep::paymentLabel($pagoEstado) }}</span>@endif
                    @if($payment?->method_label)<span class="badge-soft muted">{{ $payment->method_label }}</span>@endif
                    @if($reservation->recurrence_group_id)<span class="badge-soft muted">Recurrente · {{ $fechasGrupo->count() ?: 1 }} fecha(s)</span>@endif
                </div>

                @if($payment?->method === \App\Models\Payment::CASH)
                    <div class="border rounded-3 p-3 mb-3">
                        <div class="fw-semibold">Cobro en efectivo</div>
                        <div class="text-muted small mb-2">{{ $payment->voucher_code }} · Bs. {{ number_format($payment->amount, 2) }}</div>
                        @include('partials.payment-actor')
                        @if($puedeRecibirEfectivo)
                            <p class="small mb-2">
                                @if($payment->reservation->recurrence_group_id)
                                    Al registrar el efectivo se confirmarán todas las fechas de esta solicitud que estén pendientes de pago.
                                @else
                                    Al registrar el efectivo se confirmará la reserva.
                                @endif
                            </p>
                            <form action="/pagos/{{ $payment->id }}/recibir-efectivo" method="POST" data-submit-once class="d-flex flex-wrap gap-2">
                                @csrf
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Volver</button>
                                <button type="submit" class="btn btn-success btn-sm">Confirmar recepción de efectivo</button>
                            </form>
                        @endif
                    </div>
                @endif

                <dl class="row small mb-3">
                    @if(session('rol') !== 'externo')
                        <dt class="col-4 text-muted fw-normal">Solicitante</dt>
                        <dd class="col-8">{{ $reservation->user->name }}<br><span class="text-muted">{{ $reservation->user->email }}{{ $reservation->user->phone ? ' · ' . $reservation->user->phone : '' }}</span></dd>
                    @endif
                    <dt class="col-4 text-muted fw-normal">Actividad</dt><dd class="col-8">{{ $reservation->activity }}</dd>
                    @if($reservation->description)<dt class="col-4 text-muted fw-normal">Observaciones</dt><dd class="col-8">{{ $reservation->description }}</dd>@endif
                    @unless($detalleAgrupado)
                        <dt class="col-4 text-muted fw-normal">Fecha</dt><dd class="col-8">{{ $fecha }}</dd>
                        <dt class="col-4 text-muted fw-normal">Horario</dt><dd class="col-8">{{ substr($reservation->start_time, 0, 5) }} a {{ substr($reservation->end_time, 0, 5) }} h</dd>
                        @if($fechasGrupo->count() > 1)
                            <dt class="col-4 text-muted fw-normal">Fechas del grupo</dt>
                            <dd class="col-8">{{ $fechasGrupo->map(fn ($item) => $item->startsAt()->format('d/m'))->implode(' · ') }}</dd>
                        @endif
                    @endunless
                </dl>

                @if($detalleAgrupado)
                    <h6 class="fw-bold">Fechas de la solicitud</h6>
                    <ul class="list-group list-group-flush small mb-3">
                        @foreach($fechasGrupo as $item)
                            <li class="list-group-item px-0">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                    <span><strong>{{ $item->startsAt()->format('d/m/Y') }}</strong> · {{ $item->startsAt()->format('H:i') }} – {{ $item->endsAt()->format('H:i') }}</span>
                                    <span class="badge-soft {{ Cistep::reservationSoft($item->status) }}">{{ Cistep::reservationLabel($item->status) }}</span>
                                </div>
                                @if($item->cancel_reason || $item->rejected_reason)
                                    <div class="text-muted">{{ $item->cancel_reason ?? $item->rejected_reason }}</div>
                                @endif
                                <div class="d-flex flex-wrap gap-2">
                                    @if($item->access_code && $item->status === Cistep::CONFIRMADA)
                                        <button type="button" class="btn btn-link btn-sm px-0" data-bs-toggle="modal" data-bs-target="#modal-qr{{ $item->id }}">Ver QR de acceso</button>
                                    @endif
                                    @if(in_array(session('rol'), ['externo', 'tecnico', 'gerente'], true) && in_array($item->status, [Cistep::PENDIENTE, Cistep::APROBADA_PAGO, Cistep::CONFIRMADA], true))
                                        <button type="button" class="btn btn-link btn-sm px-0" data-bs-toggle="modal" data-bs-target="#modalCancelar{{ $item->id }}">Cancelar fecha</button>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <h6 class="fw-bold" style="color:#1B3A57;">Recursos solicitados ({{ $list->count() }})</h6>
                <ul class="list-unstyled mb-3">
                    @foreach($list as $res)
                        @php
                            $amount = $pending ? ($estimateByResource[$res->id]['amount'] ?? 0) : $res->pivot?->amount;
                            $rate = $res->pivot?->hourly_rate ?? $res->hourly_rate;
                        @endphp
                        <li class="d-flex align-items-center gap-2 py-2 border-bottom">
                            <img src="{{ $res->coverUrl() }}" alt="" width="44" height="44" class="rounded" style="object-fit:cover;">
                            <div class="flex-grow-1">
                                <div class="fw-semibold">{{ $res->name }}</div>
                                <div class="small text-muted">{{ (float) $rate <= 0 ? 'Gratuito' : 'Bs. ' . number_format($rate, 2) . ' / h' }}</div>
                            </div>
                            <div class="text-end small">
                                @if((float) $amount > 0) <strong>Bs. {{ number_format($amount, 2) }}</strong>
                                @else Gratuito @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-muted">{{ $pending ? 'Costo estimado' : 'Costo' }} {{ $detalleAgrupado ? 'del ' . $fecha : 'de esta fecha' }}</span>
                    <strong>
                        @php $total = $estimate['total'] ?? (float) $reservation->amount; @endphp
                        {{ $total > 0 ? 'Bs. ' . number_format($total, 2) : 'Gratuito' }}
                    </strong>
                </div>
                @if($payment?->method !== \App\Models\Payment::CASH)
                    @include('partials.payment-actor')
                @endif
            </div>
            @unless($puedeRecibirEfectivo)
            <div class="modal-footer">
                @if(session('rol') === 'externo' && $payment)
                    @if($payment->method === \App\Models\Payment::CASH)
                        <a href="/voucher/{{ $payment->id }}" class="btn btn-custom btn-sm">Ver voucher</a>
                    @elseif($payment->canChooseMethod())
                        <a href="/qr/{{ $payment->id }}" class="btn btn-custom btn-sm">Elegir método de pago</a>
                    @endif
                @endif
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
            @endunless
        </div>
    </div>
</div>
