<?php
namespace App\Service;

use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Lectura y validación de los datos que llegan desde los formularios.
 */
final class Entrada
{
    public static function error(string $mensaje): never
    {
        throw new UnprocessableEntityHttpException($mensaje);
    }

    public static function texto(array $d, string $k, int $max, bool $obligatorio = false, ?string $etiqueta = null): ?string
    {
        $v = isset($d[$k]) && !is_array($d[$k]) ? trim((string) $d[$k]) : '';
        $etiqueta ??= $k;
        if ($v === '') {
            if ($obligatorio) self::error("El campo «{$etiqueta}» es obligatorio.");
            return null;
        }
        if (mb_strlen($v) > $max) self::error("El campo «{$etiqueta}» admite máximo $max caracteres.");
        return $v;
    }

    public static function fecha(array $d, string $k, bool $obligatorio = false, ?string $etiqueta = null): ?\DateTimeImmutable
    {
        $v = trim((string) ($d[$k] ?? ''));
        if ($v === '') {
            if ($obligatorio) self::error('El campo «' . ($etiqueta ?? $k) . '» es obligatorio.');
            return null;
        }
        try {
            return new \DateTimeImmutable($v);
        } catch (\Exception) {
            self::error('La fecha «' . ($etiqueta ?? $k) . '» no es válida.');
        }
    }

    public static function siNo(array $d, string $k, bool $obligatorio = false, ?string $etiqueta = null): ?string
    {
        $v = strtoupper(trim((string) ($d[$k] ?? '')));
        if (in_array($v, ['SI', 'NO'], true)) return $v;
        if ($obligatorio) self::error('Indica Sí o No en «' . ($etiqueta ?? $k) . '».');
        return null;
    }

    public static function entero(array $d, string $k): ?int
    {
        return isset($d[$k]) && $d[$k] !== '' && $d[$k] !== null ? (int) $d[$k] : null;
    }

    public static function numero(array $d, string $k, ?string $etiqueta = null): ?string
    {
        $v = trim(str_replace([' ', '$'], '', (string) ($d[$k] ?? '')));
        if ($v === '') return null;
        $v = str_replace(',', '', $v);
        if (!is_numeric($v) || (float) $v < 0) self::error('El valor de «' . ($etiqueta ?? $k) . '» debe ser un número positivo.');
        return number_format((float) $v, 2, '.', '');
    }

    public static function opcion(array $d, string $k, array $validas, bool $obligatorio = true, ?string $etiqueta = null): ?string
    {
        $v = (string) ($d[$k] ?? '');
        if ($v === '' && !$obligatorio) return null;
        if (!in_array($v, $validas, true)) self::error('Selecciona un valor válido para «' . ($etiqueta ?? $k) . '».');
        return $v;
    }

    public static function email(array $d, string $k, bool $obligatorio = false, ?string $etiqueta = null): ?string
    {
        $v = self::texto($d, $k, 320, $obligatorio, $etiqueta);
        if ($v !== null && !filter_var($v, FILTER_VALIDATE_EMAIL)) self::error('El correo de «' . ($etiqueta ?? $k) . '» no es válido.');
        return $v;
    }

    public static function telefono(array $d, string $k, bool $obligatorio = false, ?string $etiqueta = null): ?string
    {
        $v = self::texto($d, $k, 15, $obligatorio, $etiqueta);
        if ($v !== null && !preg_match('/^[0-9+ ()-]{7,15}$/', $v)) self::error('El teléfono de «' . ($etiqueta ?? $k) . '» no es válido.');
        return $v;
    }

    public static function documento(array $d, string $k, bool $obligatorio = true, ?string $etiqueta = null): ?string
    {
        $v = self::texto($d, $k, 15, $obligatorio, $etiqueta);
        if ($v !== null && !preg_match('/^[A-Za-z0-9-]{3,15}$/', $v)) self::error('El número de documento de «' . ($etiqueta ?? $k) . '» no es válido.');
        return $v === null ? null : strtoupper($v);
    }
}
