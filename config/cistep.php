<?php

return [
    'opening' => env('CISTEP_OPENING', '08:00'),
    'closing' => env('CISTEP_CLOSING', '20:00'),
    'country_code' => env('CISTEP_COUNTRY_CODE', '591'),

    'payment_hours' => (int) env('CISTEP_PAYMENT_HOURS', 24),
    'payment_instructions' => env('CISTEP_PAYMENT_INSTRUCTIONS'),
    'payment_demo_mode' => false,

    // Imagen PNG o JPEG, con ruta relativa al disco privado local.
    'bank_qr_file' => env('CISTEP_BANK_QR_FILE'),
];
