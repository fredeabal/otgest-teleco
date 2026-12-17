<?php

namespace App\Libraries;

/**
 * Módulo puro (in-process) de catálogos y normalización de dominio de Órdenes de Trabajo.
 *
 * Fuente única de verdad para:
 * - Operadoras y resolución de logos.
 * - Tipos de trabajo.
 * - Estados (etiqueta y clases de badge translúcido).
 * - Meses en español.
 * - Conversión de fechas dd/mm/aaaa <-> Y-m-d.
 */
final class OrderCatalog
{
    public const OPERATORS = [
        'DIGI',
        'FINETWORK',
        'JAZZTEL',
        'LOWI',
        'MASMOVIL',
        'MOVISTAR',
        'O2',
        'ORANGE',
        'PEPEPHONE',
        'R-CABLE',
        'VIRGIN',
        'VODAFONE',
        'YOIGO',
    ];

    public const WORK_TYPES = [
        'INSTALACION'  => 'Instalación',
        'AVERIA'       => 'Avería',
        'MODIFICACION' => 'Modificación',
        'TRASLADO'     => 'Traslado',
        'PORTABILIDAD' => 'Portabilidad',
        'BAJA'         => 'Baja',
        'AUDITORIA'    => 'Auditoría',
    ];

    public const STATUSES = [
        1 => [
            'label' => 'Finalizada',
            'badge' => 'bg-success-subtle text-success border border-success-subtle',
        ],
        2 => [
            'label' => 'Escalada',
            'badge' => 'bg-warning-subtle text-warning border border-warning-subtle',
        ],
        3 => [
            'label' => 'Incidencia',
            'badge' => 'bg-danger-subtle text-danger border border-danger-subtle',
        ],
        4 => [
            'label' => 'Anulada',
            'badge' => 'bg-dark-subtle text-dark border border-dark-subtle',
        ],
    ];

    public const MONTHS = [
        '01' => 'Enero',
        '02' => 'Febrero',
        '03' => 'Marzo',
        '04' => 'Abril',
        '05' => 'Mayo',
        '06' => 'Junio',
        '07' => 'Julio',
        '08' => 'Agosto',
        '09' => 'Septiembre',
        '10' => 'Octubre',
        '11' => 'Noviembre',
        '12' => 'Diciembre',
    ];

    public static function operators(): array
    {
        return self::OPERATORS;
    }

    public static function operatorLogoFile(?string $operator): ?string
    {
        if ($operator === null || trim($operator) === '') {
            return null;
        }

        $normalized = strtoupper(trim($operator));
        if (!in_array($normalized, self::OPERATORS, true)) {
            return null;
        }

        return strtolower($normalized) . '.png';
    }

    public static function workTypes(): array
    {
        return self::WORK_TYPES;
    }

    public static function statuses(): array
    {
        return self::STATUSES;
    }

    public static function statusInfo($status): array
    {
        $code = (int) $status;
        if (isset(self::STATUSES[$code])) {
            return self::STATUSES[$code];
        }

        return [
            'label' => 'Pendiente',
            'badge' => 'bg-warning-subtle text-warning border border-warning-subtle',
        ];
    }

    public static function statusLabel($status): string
    {
        return self::statusInfo($status)['label'];
    }

    public static function months(): array
    {
        return self::MONTHS;
    }

    public static function monthName(string $month): string
    {
        $key = str_pad($month, 2, '0', STR_PAD_LEFT);

        return self::MONTHS[$key] ?? $month;
    }

    /**
     * Convierte una fecha en formato de pantalla `dd/mm/aaaa` (o `Y-m-d` ya normalizado)
     * a formato SQL `Y-m-d`. Devuelve null si está vacía o es inválida.
     */
    public static function parseDisplayDate(?string $input): ?string
    {
        if ($input === null) {
            return null;
        }

        $trimmed = trim($input);
        if ($trimmed === '') {
            return null;
        }

        $dmy = \DateTimeImmutable::createFromFormat('!d/m/Y', $trimmed);
        if ($dmy !== false && $dmy->format('d/m/Y') === $trimmed) {
            return $dmy->format('Y-m-d');
        }

        $ymd = \DateTimeImmutable::createFromFormat('!Y-m-d', $trimmed);
        if ($ymd !== false && $ymd->format('Y-m-d') === $trimmed) {
            return $ymd->format('Y-m-d');
        }

        return null;
    }

    /**
     * Formatea una fecha SQL (`Y-m-d` o timestamp) a `dd/mm/aaaa`.
     */
    public static function formatDisplayDate(?string $dbDate): string
    {
        if ($dbDate === null || trim($dbDate) === '') {
            return '';
        }

        $ymd = \DateTimeImmutable::createFromFormat('!Y-m-d', trim($dbDate));
        if ($ymd !== false) {
            return $ymd->format('d/m/Y');
        }

        $ts = strtotime($dbDate);

        return $ts !== false ? date('d/m/Y', $ts) : '';
    }
}
