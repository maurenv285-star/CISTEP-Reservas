@extends('layouts.app')

@section('content')

<div class="page-head no-print">
    <h3>Voucher de pago</h3>

    <button onclick="window.print()" class="btn btn-custom">
        <i class="bi bi-printer"></i> Imprimir
    </button>
</div>

@if(session('success'))
    <div class="alert alert-success no-print">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger no-print">{{ session('error') }}</div>
@endif

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="panel printable" id="voucherPrintable">


            <div class="text-center mb-3">
                <h4 class="fw-bold mb-0" style="color:#1B3A57;">CISTEP - Comprobante de Pago</h4>
                <p class="text-muted small mb-0">Centro Integral de Servicios Tecnológicos de Potosí</p>
            </div>

            <hr>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0">{{ $payment->voucher_code }}</h5>
                <span class="badge-soft {{ \App\Support\Cistep::paymentSoft($payment->status) }}">{{ $payment->status_label }}</span>
            </div>

            <p><strong>Usuario:</strong> {{ $payment->reservation->user->name }}</p>
            @php $breakdown = $payment->resourceBreakdown() @endphp
            <p class="mb-1"><strong>{{ $breakdown->count() > 1 ? 'Recursos (' . $breakdown->count() . ')' : 'Recurso' }}:</strong></p>
            <ul class="list-unstyled small border rounded-3 p-2 mb-3">
                @foreach($breakdown as $row)
                    <li class="d-flex justify-content-between py-1"><span>{{ $row['resource']->name }}</span><span>{{ $row['amount'] > 0 ? 'Bs. ' . number_format($row['amount'], 2) : 'Gratuito' }}</span></li>
                @endforeach
            </ul>
            <p><strong>Actividad:</strong> {{ $payment->reservation->activity }}</p>
            @php
                $covered = $payment->coveredReservations()->sortBy('reservation_date')->values();
                $first = $covered->first() ?? $payment->reservation;
                $dur = $first->durationHours();
            @endphp
            <p><strong>{{ $covered->count() > 1 ? 'Fechas (' . $covered->count() . ')' : 'Fecha' }}:</strong>
                {{ $covered->map(fn ($r) => \Carbon\Carbon::parse($r->reservation_date)->format('d/m/Y'))->implode(', ') }}</p>
            <p><strong>Horario:</strong> {{ substr($first->start_time,0,5) }} - {{ substr($first->end_time,0,5) }}
                <span class="text-muted">({{ rtrim(rtrim(number_format($dur, 2), '0'), '.') }} h{{ $covered->count() > 1 ? ' por fecha' : '' }})</span></p>
            <p><strong>Monto:</strong> Bs. {{ number_format($payment->amount, 2) }}</p>
            @if($payment->method_label)<p><strong>Método de pago:</strong> {{ $payment->method_label }}</p>@endif
            @include('partials.payment-actor')
            <p><strong>Estado del pago:</strong> {{ $payment->status_label }}</p>
            <p><strong>Fecha de emisión:</strong> {{ $payment->created_at->format('d/m/Y H:i') }}</p>

            @if($payment->reservation->access_code)
                <p><strong>Código de acceso:</strong> {{ $payment->reservation->access_code }}</p>
            @endif

            <div class="text-center my-3">
                <div class="mx-auto" style="width:170px;">{!! str_replace('<svg ', '<svg style="width:100%;height:auto;display:block" ', \App\Support\QrCode::svg('CISTEP|VOUCHER|' . $payment->voucher_code . '|' . ($payment->reservation->access_code ?? 'PENDIENTE'))) !!}</div>
                <div class="small text-muted mt-1">QR interno de identificación del voucher (no es un QR de pago).</div>
            </div>

            @if($payment->canReceiveCash())
                <div class="alert alert-warning mt-3 mb-0 no-print">
                    La reserva se confirmará cuando se registre la recepción del efectivo.
                    @if($cashCollector)
                        <form action="/pagos/{{ $payment->id }}/recibir-efectivo" method="POST" data-submit-once class="mt-2">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm">Confirmar recepción de efectivo</button>
                        </form>
                    @endif
                </div>
            @elseif($payment->isAwaitingCash())
                <div class="alert alert-warning mt-3 mb-0 no-print">
                    La reserva ya no admite el registro de este cobro en efectivo.
                </div>
            @elseif($payment->status === 'sin_comprobante' && $payment->canChooseMethod())
                <div class="alert alert-warning mt-3 mb-0 no-print">
                    El pago está pendiente.
                    @if(session('rol') === 'externo') <a href="/qr/{{ $payment->id }}">Ver opciones de pago</a>. @endif
                </div>
            @elseif($payment->status === 'en_revision')
                <div class="alert alert-warning mt-3 mb-0 no-print">
                    Tu comprobante está en revisión. La reserva se confirma cuando el pago sea validado.
                </div>
            @elseif(in_array($payment->status, ['observado','rechazado']))
                <div class="alert alert-danger mt-3 mb-0 no-print">
                    Comprobante {{ \App\Support\Cistep::paymentLabel($payment->status) }}: {{ $payment->review_note }}
                    @if(session('rol') === 'externo' && $payment->canChooseMethod())
                        <br><a href="/qr/{{ $payment->id }}">Subir un comprobante nuevo</a>
                    @endif
                </div>
            @elseif($payment->status === 'validado')
                <div class="alert alert-success mt-3 mb-0 no-print">
                    Pago validado. La reserva está confirmada.
                </div>
            @endif

            @if(session('rol') !== 'tecnico' && $payment->receipts->isNotEmpty())
                <hr class="no-print">
                <h6 class="fw-bold no-print">Historial de comprobantes</h6>
                <ul class="small mb-0 no-print">
                    @foreach($payment->receipts as $rc)
                        <li>
                            <a href="/comprobantes/{{ $rc->id }}" target="_blank" rel="noopener">Ver archivo</a> ·
                            {{ $rc->created_at->format('d/m/Y H:i') }} —
                            {{ \App\Support\Cistep::paymentLabel($rc->status) }}
                            @if($rc->reviewer) por {{ $rc->reviewer->name }} ({{ optional($rc->reviewed_at)->format('d/m/Y H:i') }}) @endif
                            @if($rc->review_note) · {{ $rc->review_note }} @endif
                        </li>
                    @endforeach
                </ul>
            @endif

        </div>
    </div>
</div>

@endsection
