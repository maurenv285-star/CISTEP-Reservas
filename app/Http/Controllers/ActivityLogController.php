<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

/** Registro de actividad: el administrador lo revisa y el gerente lo consulta. */
class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = ActivityLog::with('user')
            ->when($request->filled('accion'), fn ($q) => $q->where('action', 'like', $request->accion . '%'))
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        return view('actividad', compact('logs'));
    }
}
