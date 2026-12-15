<?php
namespace App\Service;

use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Firmas manuscritas capturadas con el mouse o el dedo en un canvas (data URL JPEG o PNG).
 */
final class Firmas
{
    public const MAX_BYTES = 600 * 1024;

    /** Convierte "data:image/jpeg;base64,..." en binario validado */
    public function decodificar(?string $dataUrl, bool $obligatoria = true, string $quien = ''): ?string
    {
        if ($dataUrl === null || $dataUrl === '') {
            if ($obligatoria) {
                throw new UnprocessableEntityHttpException(trim("La firma $quien es obligatoria."));
            }
            return null;
        }
        if (!preg_match('#^data:image/(jpeg|png);base64,([A-Za-z0-9+/=]+)$#', $dataUrl, $m)) {
            throw new UnprocessableEntityHttpException('La firma no tiene un formato válido.');
        }
        $bin = base64_decode($m[2], true);
        if ($bin === false || strlen($bin) > self::MAX_BYTES || @getimagesizefromstring($bin) === false) {
            throw new UnprocessableEntityHttpException('La firma no es una imagen válida.');
        }
        return $bin;
    }

    public static function aDataUri(mixed $bin): ?string
    {
        if (is_resource($bin)) {
            $bin = stream_get_contents($bin);
        }
        if (!$bin) {
            return null;
        }
        $mime = str_starts_with($bin, "\x89PNG") ? 'image/png' : 'image/jpeg';
        return "data:$mime;base64," . base64_encode($bin);
    }
}
