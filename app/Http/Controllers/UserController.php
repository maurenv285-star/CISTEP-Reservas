<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        $users = User::orderBy('name')->get();

        return view('usuarios', compact('users'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'role' => 'required|in:tecnico,admin,gerente,externo',
            'phone' => 'nullable|string|max:30',
            'password' => 'required|string|min:8',
        ]);

        $data['password'] = Hash::make($data['password']);
        $data['is_active'] = true;

        $user = User::create($data);

        ActivityLog::record('usuario.creado', "Creó al usuario {$user->email} con rol {$user->role}.", $user);

        return back()->with('success', 'Usuario creado correctamente.');
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => 'required|in:tecnico,admin,gerente,externo',
            'phone' => 'nullable|string|max:30',
            'password' => 'nullable|string|min:8',
        ]);

        if ($user->id === auth()->id() && $data['role'] !== $user->role) {
            return back()->with('error', 'No puedes cambiar tu propio rol.');
        }

        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }

        $oldRole = $user->role;
        $user->update($data);

        // Si deja de ser técnico, pierde sus asignaciones de laboratorio.
        if ($oldRole === 'tecnico' && $user->role !== 'tecnico') {
            $user->assignedResources()->detach();
        }

        ActivityLog::record('usuario.actualizado', "Actualizó al usuario {$user->email}" . ($oldRole !== $user->role ? " (rol {$oldRole} → {$user->role})" : '') . '.', $user);

        return back()->with('success', 'Usuario actualizado correctamente.');
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'No puedes eliminar tu propio usuario mientras tienes sesión activa.');
        }

        if ($user->reservations()->exists()) {
            return back()->with('error', 'No se puede eliminar: el usuario tiene reservas registradas.');
        }

        $email = $user->email;
        $user->delete();

        ActivityLog::record('usuario.eliminado', "Eliminó al usuario {$email}.");

        return back()->with('success', 'Usuario eliminado correctamente.');
    }

    /** Activa o desactiva una cuenta sin borrar su historial. */
    public function toggle($id)
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'No puedes desactivar tu propia cuenta.');
        }

        $user->update(['is_active' => ! ($user->is_active !== false)]);

        ActivityLog::record(
            $user->is_active ? 'usuario.activado' : 'usuario.desactivado',
            ($user->is_active ? 'Activó' : 'Desactivó') . " la cuenta de {$user->email}.",
            $user
        );

        return back()->with('success', $user->is_active ? 'Cuenta activada.' : 'Cuenta desactivada: ya no puede iniciar sesión.');
    }
}
