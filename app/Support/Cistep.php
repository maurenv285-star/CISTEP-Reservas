<?php

namespace App\Support;

/**
 * Vocabulario único de estados (documento, sección 4). Los mismos nombres se
 * usan en la base de datos, los controladores y las vistas.
 */
class Cistep
{
    // Estados de la reserva
    public const PENDIENTE = 'pendiente';
    public const APROBADA_PAGO = 'aprobada_pago_pendiente';
    public const CONFIRMADA = 'confirmada';
    public const COMPLETADA = 'completada';
    public const RECHAZADA = 'rechazada';
    public const CANCELADA = 'cancelada';
    public const EXPIRADA = 'expirada';

    // Estados del pago
    public const SIN_COMPROBANTE = 'sin_comprobante';
    public const EN_REVISION = 'en_revision';
    public const VALIDADO = 'validado';
    public const OBSERVADO = 'observado';
    public const PAGO_RECHAZADO = 'rechazado';
    public const NO_APLICA = 'no_aplica';

    public const RESERVATION_STATUSES = [
        self::PENDIENTE => ['Pendiente', 'bg-warning text-dark'],
        self::APROBADA_PAGO => ['Aprobada, pago pendiente', 'bg-info text-dark'],
        self::CONFIRMADA => ['Confirmada', 'bg-success'],
        self::COMPLETADA => ['Completada', 'bg-primary'],
        self::RECHAZADA => ['Rechazada', 'bg-danger'],
        self::CANCELADA => ['Cancelada', 'bg-secondary'],
        self::EXPIRADA => ['Expirada', 'bg-dark'],
    ];

    public const PAYMENT_STATUSES = [
        self::SIN_COMPROBANTE => ['Sin comprobante', 'bg-secondary'],
        self::EN_REVISION => ['En revisión', 'bg-warning text-dark'],
        self::VALIDADO => ['Validado', 'bg-success'],
        self::OBSERVADO => ['Observado', 'bg-info text-dark'],
        self::PAGO_RECHAZADO => ['Rechazado', 'bg-danger'],
        self::NO_APLICA => ['No aplica', 'bg-light text-dark border'],
    ];

    public const ROLES = [
        'admin' => 'Administrador',
        'gerente' => 'Gerente',
        'tecnico' => 'Técnico',
        'externo' => 'Usuario externo',
    ];

    public static function reservationLabel(?string $status): string
    {
        return self::RESERVATION_STATUSES[$status][0] ?? ucfirst((string) $status);
    }

    public static function reservationBadge(?string $status): string
    {
        return self::RESERVATION_STATUSES[$status][1] ?? 'bg-secondary';
    }

    /** Convierte la clase de color de Bootstrap de un estado en la variante discreta (.badge-soft). */
    public static function soft(string $bootstrapClass): string
    {
        return match (true) {
            str_contains($bootstrapClass, 'success') => 'ok',
            str_contains($bootstrapClass, 'warning') => 'warn',
            str_contains($bootstrapClass, 'danger') => 'bad',
            str_contains($bootstrapClass, 'info'), str_contains($bootstrapClass, 'primary') => 'info',
            default => 'muted',
        };
    }

    public static function reservationSoft(?string $status): string
    {
        return self::soft(self::reservationBadge($status));
    }

    public static function paymentSoft(?string $status): string
    {
        return self::soft(self::paymentBadge($status));
    }

    public static function paymentLabel(?string $status): string
    {
        return self::PAYMENT_STATUSES[$status][0] ?? ucfirst((string) $status);
    }

    public static function paymentBadge(?string $status): string
    {
        return self::PAYMENT_STATUSES[$status][1] ?? 'bg-secondary';
    }

    /** Color de cada estado en el calendario. */
    public static function calendarColor(string $key): string
    {
        return match ($key) {
            self::PENDIENTE => '#ffc107',
            self::APROBADA_PAGO => '#0dcaf0',
            self::CONFIRMADA => '#198754',
            self::COMPLETADA => '#0d6efd',
            'mantenimiento' => '#fd7e14',
            'bloqueo' => '#6c757d',
            default => '#adb5bd',
        };
    }

    public static function days(): array
    {
        return [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 0 => 'Domingo'];
    }
}
