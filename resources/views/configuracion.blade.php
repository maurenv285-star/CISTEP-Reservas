@extends('layouts.app')

@section('content')
<div class="page-head">
    <div>
        <h3>Configuración general</h3>
        <p>Parámetros de operación del sistema. Los cambios se aplican de inmediato.</p>
    </div>
</div>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="row g-3">
    <div class="col-lg-8">
        <form action="/configuracion" method="POST" class="panel">
            @csrf
            @method('PUT')
            <div class="row g-3">
                @foreach($fields as $key => $f)
                    @php [$cfgKey, $type, $label, $help] = $f @endphp
                    <div class="{{ $type === 'text' ? 'col-12' : 'col-md-6' }}">
                        @if($type === 'bool')
                            <div class="form-check form-switch mt-4">
                                <input class="form-check-input" type="checkbox" role="switch" name="{{ $key }}" id="f_{{ $key }}" value="1" @checked(old($key, $values[$key]))>
                                <label class="form-check-label" for="f_{{ $key }}">{{ $label }}</label>
                            </div>
                        @elseif($type === 'text')
                            <label class="form-label fw-semibold" for="f_{{ $key }}">{{ $label }}</label>
                            <textarea class="form-control" rows="3" maxlength="1500" name="{{ $key }}" id="f_{{ $key }}">{{ old($key, $values[$key]) }}</textarea>
                        @else
                            <label class="form-label fw-semibold" for="f_{{ $key }}">{{ $label }}</label>
                            <input class="form-control" name="{{ $key }}" id="f_{{ $key }}"
                                   type="{{ $type === 'time' ? 'time' : ($type === 'int' ? 'number' : 'text') }}"
                                   value="{{ old($key, $values[$key]) }}">
                        @endif
                        @if($help)<div class="form-text">{{ $help }}</div>@endif
                    </div>
                @endforeach
            </div>
            <div class="mt-4"><button class="btn btn-custom"><i class="bi bi-check2"></i> Guardar configuración</button></div>
        </form>
    </div>

    <div class="col-lg-4">
        <div class="panel mb-3">
            <h6 class="fw-bold" style="color:#1B3A57;">Estado del sistema</h6>
            <dl class="mb-0 small">
                @foreach($system as $k => $v)
                    <dt class="text-muted fw-normal">{{ $k }}</dt><dd class="fw-semibold">{{ $v }}</dd>
                @endforeach
            </dl>
        </div>
        <div class="panel">
            <h6 class="fw-bold" style="color:#1B3A57;">Cuentas y recursos</h6>
            <ul class="list-unstyled mb-0">
                @foreach($counts as $k => $v)
                    <li class="d-flex justify-content-between py-1 border-bottom"><span>{{ $k }}</span><strong>{{ $v }}</strong></li>
                @endforeach
            </ul>
        </div>
    </div>
</div>
@endsection
