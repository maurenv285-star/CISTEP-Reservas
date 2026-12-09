<?php

/*
|--------------------------------------------------------------------------
| Políticas de reserva del CISTEP
|--------------------------------------------------------------------------
| Valores pendientes de confirmar con el Centro (sección 16 del documento).
| Se pueden cambiar desde el archivo .env sin tocar el código.
*/
return [
    // ¿Una solicitud "Pendiente" retiene el horario mientras el técnico la revisa?
    'pending_holds_slot' => env('CISTEP_PENDING_HOLDS_SLOT', true),

    // Horas que puede permanecer Pendiente una solicitud antes de expirar.
    'review_hours' => (int) env('CISTEP_REVIEW_HOURS', 48),

    // Horas que tiene el usuario para pagar/cargar comprobante tras la aprobación.
    'payment_hours' => (int) env('CISTEP_PAYMENT_HOURS', 24),

    // Horas mínimas de anticipación para que el usuario cancele una reserva confirmada.
    'cancel_min_hours' => (int) env('CISTEP_CANCEL_MIN_HOURS', 24),

    // Datos de pago que define el Centro. NO se inventan: si están vacíos, la pantalla de pago
    // avisa que el Centro aún no los configuró.
    // Instrucciones (texto libre: banco, cuenta, titular, referencia…).
    'payment_instructions' => env('CISTEP_PAYMENT_INSTRUCTIONS'),

];
