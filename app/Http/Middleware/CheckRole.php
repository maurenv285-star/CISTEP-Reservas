<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protege rutas según el rol REAL del usuario autenticado (base de datos).
 * La autorización se verifica siempre en el servidor; ocultar botones no basta.
 *
 * Uso: Route::middleware('role:admin,gerente')->group(...)
 */
class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$rolesPermitidos): Response
    {
        if (! Auth::check()) {
            return redirect('/')->with('error', 'Debes iniciar sesión para acceder.');
        }

        // Si el administrador desactiva la cuenta, la sesión abierta deja de servir de inmediato.
        if (Auth::user()->is_active === false) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect('/')->with('error', 'Tu cuenta está desactivada. Comunícate con el administrador.');
        }

        $rol = Auth::user()->role;

        // Mantiene sincronizados los datos de sesión que leen las vistas, aunque
        // un administrador cambie el rol de la persona mientras tiene sesión abierta.
        if (session('rol') !== $rol) {
            session(['rol' => $rol, 'user_id' => Auth::id(), 'user_name' => Auth::user()->name, 'user_email' => Auth::user()->email]);
        }

        if (! in_array($rol, $rolesPermitidos, true)) {
            abort(403, 'No tienes permiso para acceder a esta sección.');
        }

        return $next($request);
    }
}
