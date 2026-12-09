<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        // Si ya hay sesión activa, mándalo directo a su panel.
        if (session('rol')) {
            return redirect('/dashboard-' . session('rol'));
        }

        return view('login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (!Auth::attempt($credentials)) {
            return back()
                ->withErrors(['email' => 'Credenciales incorrectas.'])
                ->withInput($request->only('email'));
        }

        $user = Auth::user();

        // Cuenta desactivada por el administrador: no puede ingresar.
        if ($user->is_active === false) {
            Auth::logout();

            return back()
                ->withErrors(['email' => 'Tu cuenta está desactivada. Comunícate con el administrador.'])
                ->withInput($request->only('email'));
        }

        $request->session()->regenerate();

        // Compatibilidad con las vistas existentes, que leen session('rol').
        session([
            'rol' => $user->role,
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_email' => $user->email,
        ]);

        return redirect('/dashboard-' . $user->role);
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
