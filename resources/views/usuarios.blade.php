@extends('layouts.app')

@section('content')

<div class="page-head"><div><h3>Usuarios y cuentas</h3><p>Crear, editar y activar o desactivar cuentas; asignar roles.</p></div></div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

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
            @forelse($users as $user)
                @php
                    $rolBadge = match($user->role) {
                        'admin' => 'bg-primary',
                        'gerente' => 'bg-info text-dark',
                        'externo' => 'bg-secondary',
                        default => 'bg-success',
                    };
                @endphp
                <tr>
                    <td>{{ $user->id }}</td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="avatar">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
                            {{ $user->name }}
                        </div>
                    </td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->phone ?: '—' }}</td>
                    <td><span class="badge {{ $rolBadge }}">{{ \App\Support\Cistep::ROLES[$user->role] ?? ucfirst($user->role) }}</span></td>
                    <td>
                        @if($user->is_active === false)
                            <span class="badge-soft muted">Desactivada</span>
                        @else
                            <span class="badge-soft ok">Activa</span>
                        @endif
                    </td>
                    <td>
                        <div class="actions">
                            @if($user->id !== auth()->id())
                                <form action="/usuarios/{{ $user->id }}/estado" method="POST">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-{{ $user->is_active === false ? 'success' : 'warning' }}" title="{{ $user->is_active === false ? 'Activar cuenta' : 'Desactivar cuenta' }}">
                                        <i class="bi bi-{{ $user->is_active === false ? 'person-check' : 'person-slash' }}"></i>
                                        {{ $user->is_active === false ? 'Activar' : 'Desactivar' }}
                                    </button>
                                </form>
                            @endif
                            <button class="btn btn-sm btn-outline-secondary"
                                    data-bs-toggle="modal" data-bs-target="#modalEditar{{ $user->id }}">
                                <i class="bi bi-pencil"></i>
                            </button>

                            <form action="/usuarios/{{ $user->id }}" method="POST" data-submit-once>
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>

                <div class="modal fade" id="modalEditar{{ $user->id }}" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form action="/usuarios/{{ $user->id }}" method="POST">
                                @csrf
                                @method('PUT')
                                <div class="modal-header">
                                    <h5 class="modal-title">Editar {{ $user->name }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    @include('partials.user-form', ['user' => $user])
                                </div>
                                <div class="modal-footer">
                                    <button type="submit" class="btn btn-custom">Guardar cambios</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <tr><td colspan="7" class="text-center text-muted">No hay usuarios registrados.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="modal fade" id="modalCrearUsuario" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="/usuarios" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Nuevo Usuario</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    @include('partials.user-form', ['user' => null])
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-custom">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
