<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\ResourceController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\SettingsController;

/*
|--------------------------------------------------------------------------
| Autenticación
|--------------------------------------------------------------------------
*/
Route::get('/', [AuthController::class, 'showLogin']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout']);

/*
|--------------------------------------------------------------------------
| Dashboards por rol
|--------------------------------------------------------------------------
*/
Route::middleware('role:tecnico')->get('/dashboard-tecnico', [DashboardController::class, 'tecnico']);
Route::middleware('role:admin')->get('/dashboard-admin', [DashboardController::class, 'admin']);
Route::middleware('role:gerente')->get('/dashboard-gerente', [DashboardController::class, 'gerente']);
Route::middleware('role:externo')->get('/dashboard-externo', [DashboardController::class, 'externo']);

/*
|--------------------------------------------------------------------------
| Reservas (matriz de permisos del documento, sección 3.1)
|--------------------------------------------------------------------------
| - Ver: admin y gerente todas; técnico las de sus laboratorios; externo las suyas.
| - Solicitar: solo usuario externo.
| - Aprobar / rechazar: solo técnico (de sus laboratorios).
| - Cancelar: externo (propia, según plazo), técnico (sus laboratorios) y gerente.
*/
Route::middleware('role:tecnico,admin,gerente,externo')->get('/reservas', [ReservationController::class, 'index']);
Route::middleware('role:externo')->post('/reservas', [ReservationController::class, 'store']);
Route::middleware('role:externo')->post('/reservas/previsualizar', [ReservationController::class, 'preview']);

Route::middleware('role:tecnico')->group(function () {
    Route::post('/reservas/{id}/aprobar', [ReservationController::class, 'approve']);
    Route::post('/reservas/{id}/rechazar', [ReservationController::class, 'reject']);
});

Route::middleware('role:externo,tecnico,gerente')->post('/reservas/{id}/cancelar', [ReservationController::class, 'cancel']);

/*
|--------------------------------------------------------------------------
| Recursos / Laboratorios
|--------------------------------------------------------------------------
| Todos los roles consultan el catálogo y las fotografías. Solo el TÉCNICO registra, edita,
| elimina/desactiva recursos, sube fotografías y fija tarifas y disponibilidad (el administrador no).
*/
Route::middleware('role:tecnico,admin,gerente,externo')->group(function () {
    Route::get('/recursos', [ResourceController::class, 'index']);
    Route::get('/recursos/imagen/{id}', [ResourceController::class, 'image'])->whereNumber('id');
    Route::get('/recursos/{id}', [ResourceController::class, 'show'])->whereNumber('id');
});

Route::middleware('role:tecnico')->group(function () {
    Route::post('/recursos', [ResourceController::class, 'store']);
    Route::put('/recursos/{id}', [ResourceController::class, 'update'])->whereNumber('id');
    Route::delete('/recursos/{id}', [ResourceController::class, 'destroy'])->whereNumber('id');
    Route::delete('/recursos/imagenes/{id}', [ResourceController::class, 'destroyImage'])->whereNumber('id');
    Route::post('/recursos/imagenes/{id}/portada', [ResourceController::class, 'setCover'])->whereNumber('id');
});

/*
|--------------------------------------------------------------------------
| Calendario y bloqueos (el técnico registra mantenimiento/bloqueos)
|--------------------------------------------------------------------------
*/
Route::middleware('role:tecnico,admin,gerente,externo')->get('/calendario', [CalendarController::class, 'index']);

Route::middleware('role:tecnico')->group(function () {
    Route::post('/bloqueos', [CalendarController::class, 'storeBlock']);
    Route::delete('/bloqueos/{id}', [CalendarController::class, 'destroyBlock']);
});

/*
|--------------------------------------------------------------------------
| Usuarios (solo admin)
|--------------------------------------------------------------------------
*/
Route::middleware('role:admin')->group(function () {
    Route::get('/usuarios', [UserController::class, 'index']);
    Route::post('/usuarios', [UserController::class, 'store']);
    Route::put('/usuarios/{id}', [UserController::class, 'update']);
    Route::post('/usuarios/{id}/estado', [UserController::class, 'toggle'])->whereNumber('id');
    Route::get('/configuracion', [SettingsController::class, 'index']);
    Route::put('/configuracion', [SettingsController::class, 'update']);
    Route::delete('/usuarios/{id}', [UserController::class, 'destroy']);
});

/*
|--------------------------------------------------------------------------
| Reportes, estadísticas y registro de actividad
|--------------------------------------------------------------------------
*/
Route::middleware('role:admin,gerente,tecnico')->get('/reportes', [ReportController::class, 'reportes']);
Route::middleware('role:admin,gerente,tecnico')->get('/reportes/exportar', [ReportController::class, 'exportar']);
Route::middleware('role:admin,gerente')->group(function () {
    Route::get('/estadisticas', [ReportController::class, 'estadisticas']);
    Route::get('/actividad', [ActivityLogController::class, 'index']);
});

/*
|--------------------------------------------------------------------------
| Pagos: el externo carga comprobantes; el gerente los revisa
|--------------------------------------------------------------------------
*/
Route::middleware('role:externo,gerente')->group(function () {
    Route::get('/pagos', [PaymentController::class, 'index']);
    Route::get('/qr/{paymentId}', [PaymentController::class, 'qr']);
    Route::get('/comprobantes/{receiptId}', [PaymentController::class, 'receipt'])->whereNumber('receiptId');
    Route::get('/qr-banco', [PaymentController::class, 'bankQr']);
});

Route::middleware('role:externo')->post('/qr/{paymentId}/confirmar', [PaymentController::class, 'confirmar']);
Route::middleware('role:externo')->post('/pagos/{paymentId}/elegir-efectivo', [PaymentController::class, 'elegirEfectivo']);
Route::middleware('role:externo,gerente,tecnico')->get('/voucher/{paymentId}', [PaymentController::class, 'voucher']);
Route::middleware('role:tecnico,gerente')->post('/pagos/{id}/recibir-efectivo', [PaymentController::class, 'recibirEfectivo']);

Route::middleware('role:gerente')->group(function () {
    Route::post('/pagos/{id}/validar', [PaymentController::class, 'validar']);
    Route::post('/pagos/{id}/observar', [PaymentController::class, 'observar']);
    Route::post('/pagos/{id}/rechazar', [PaymentController::class, 'rechazar']);
    Route::post('/pagos/{id}/devolucion', [PaymentController::class, 'devolucion']);
});

/*
|--------------------------------------------------------------------------
| Notificaciones (cualquier rol autenticado)
|--------------------------------------------------------------------------
*/
Route::middleware('role:tecnico,admin,gerente,externo')->group(function () {
    Route::get('/notificaciones/{id}/ir', [NotificationController::class, 'ir']);
    Route::post('/notificaciones/marcar-leidas', [NotificationController::class, 'marcarTodasLeidas']);
});
