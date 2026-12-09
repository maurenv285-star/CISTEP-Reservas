<div class="mb-3">
    <label class="form-label fw-bold">Nombre</label>
    <input type="text" name="name" class="form-control" required
           value="{{ old('name', $user->name ?? '') }}">
</div>

<div class="mb-3">
    <label class="form-label fw-bold">Correo</label>
    <input type="email" name="email" class="form-control" required
           value="{{ old('email', $user->email ?? '') }}">
</div>

<div class="mb-3">
    <label class="form-label fw-bold">Teléfono / WhatsApp</label>
    <input type="text" name="phone" class="form-control" maxlength="30" placeholder="Ej: 71234567"
           value="{{ old('phone', $user->phone ?? '') }}">
</div>

<div class="mb-3">
    <label class="form-label fw-bold">Rol</label>
    <select name="role" class="form-select" required>
        @foreach(\App\Support\Cistep::ROLES as $value => $label)
            <option value="{{ $value }}" @selected(old('role', $user->role ?? '') === $value)>
                {{ $label }}
            </option>
        @endforeach
    </select>
</div>

<div class="mb-3">
    <label class="form-label fw-bold">
        Contraseña
        @if($user) <span class="text-muted small">(dejar en blanco para no cambiarla)</span> @endif
    </label>
    <input type="password" name="password" class="form-control" {{ $user ? '' : 'required' }} minlength="8">
</div>
