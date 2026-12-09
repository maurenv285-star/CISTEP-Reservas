@extends('layouts.app')

@section('content')

<div class="page-head"><div><h3>Pago de la solicitud</h3><p>Un solo pago cubre todos los recursos y fechas de la solicitud.</p></div></div>

@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="row justify-content-center">

    <div class="col-lg-6 col-xl-5">
        <div class="panel text-center">

            @php $breakdown = $payment->resourceBreakdown() @endphp
            <div class="text-start border rounded-3 p-3 mb-3">
                <div class="fw-semibold mb-2" style="color:#1B3A57;">Detalle de la solicitud</div>
                @foreach($breakdown as $row)
                    <div class="d-flex justify-content-between align-items-center small py-1 border-bottom gap-2">
                        <span><i class="bi bi-box-seam me-1"></i>{{ $row['resource']->name }}@if($row['dates'] > 1) <span class="text-muted">· {{ $row['dates'] }} fechas</span>@endif</span>
                        <span>{{ $row['amount'] > 0 ? 'Bs. ' . number_format($row['amount'], 2) : 'Gratuito' }}</span>
                    </div>
                @endforeach
                <div class="d-flex justify-content-between mt-2 fw-bold"><span>Total a pagar</span><span>Bs. {{ number_format($payment->amount, 2) }}</span></div>
                <div class="small text-muted mt-1">Voucher: {{ $payment->voucher_code }}</div>
                @include('partials.payment-actor')
            </div>

            <span class="badge-soft {{ \App\Support\Cistep::paymentSoft($payment->status) }} mb-3 d-inline-block">
                {{ $payment->status_label }}
            </span>

            @if($payment->review_note && in_array($payment->status, ['observado','rechazado']))
                <div class="alert alert-warning text-start small">
                    <strong>Motivo:</strong> {{ $payment->review_note }}
                </div>
            @endif

            @if($payment->reservation->payment_deadline && ($payment->canChooseMethod() || $payment->canReceiveCash()))
                <p class="small text-muted">Plazo para pagar: {{ $payment->reservation->payment_deadline->format('d/m/Y H:i') }}</p>
            @endif

            @if(session('rol') === 'externo' && $payment->canChooseMethod())
                <h5 class="fw-bold text-start">Elige cómo pagar</h5>
                <div class="row g-2">
                    <div class="col-sm-6">
                        <form action="/qr/{{ $payment->id }}" method="GET">
                            <button type="submit" name="metodo" value="qr" class="btn btn-outline-primary w-100" @disabled(! $qrPaymentAvailable)>Pagar por QR</button>
                        </form>
                    </div>
                    <div class="col-sm-6">
                        <form action="/pagos/{{ $payment->id }}/elegir-efectivo" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-outline-primary w-100">Pagar en efectivo</button>
                        </form>
                        <p class="small text-muted mt-2 mb-0">El técnico registra el cobro en el CISTEP.</p>
                    </div>
                </div>

                @if(! $qrPaymentAvailable)
                    <div class="alert alert-warning text-start small mt-3 mb-0" role="status">Pago por QR no disponible</div>
                @elseif(request()->query('metodo') === 'qr' || $errors->has('comprobante'))
                    <section class="border-top mt-3 pt-3" aria-labelledby="titulo-pago-qr">
                        <h5 id="titulo-pago-qr" class="fw-bold">Pago por QR</h5>
                        @unless($paymentDemoMode)
                            <div class="mx-auto my-3 p-2 bg-white border rounded" style="width:fit-content;">
                                <img src="/qr-banco" alt="QR bancario del CISTEP" style="width:220px;max-width:100%;height:auto;">
                            </div>
                            <p class="small text-muted">Escanea el QR bancario para realizar la transferencia y adjunta el comprobante.</p>

                            @if($instructions = config('cistep.payment_instructions'))
                                <div class="alert alert-light border text-start small" style="white-space:pre-line;">{{ $instructions }}</div>
                            @endif
                        @endunless

                        <form action="/qr/{{ $payment->id }}/confirmar" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="mb-3 text-start">
                                <label for="comprobante" class="form-label fw-bold small">{{ $paymentDemoMode ? 'Adjunta un comprobante de prueba' : 'Adjunta tu comprobante' }} (JPG, PNG o PDF)</label>
                                <input type="file" id="comprobante" name="comprobante" class="form-control @error('comprobante') is-invalid @enderror"
                                       accept=".jpg,.jpeg,.png,.pdf" @error('comprobante') aria-invalid="true" aria-describedby="error-comprobante" @enderror required>
                                @error('comprobante')
                                    <div id="error-comprobante" class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <button type="submit" class="btn btn-custom w-100">Enviar comprobante</button>
                        </form>
                    </section>
                @endif
            @else
                <a href="/voucher/{{ $payment->id }}" class="btn btn-custom w-100">Ver voucher</a>
            @endif

        </div>
    </div>

</div>

@endsection
