<?php
namespace App\Service;

use Doctrine\DBAL\Connection;

/**
 * Radicado del caso: ACCJD + fecha (ddmmaaaa) + consecutivo diario de 4 dígitos. Ej: ACCJD150920250002
 */
final class Radicados
{
    public const PREFIJO = 'ACCJD';

    public function __construct(private Connection $db) {}

    public function siguiente(\DateTimeInterface $fecha): string
    {
        $base = self::PREFIJO . $fecha->format('dmY');
        $ultimo = $this->db->fetchOne(
            'SELECT MAX(TO_NUMBER(SUBSTR(ACRE_RADICADO, :p))) FROM ACTA_REPARTO_ENTREVISTA WHERE ACRE_RADICADO LIKE :b',
            ['p' => strlen($base) + 1, 'b' => $base . '%']
        );
        return $base . str_pad((string) (((int) $ultimo) + 1), 4, '0', STR_PAD_LEFT);
    }
}
