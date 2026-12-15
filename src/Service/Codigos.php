<?php
namespace App\Service;

use Doctrine\DBAL\Connection;

/**
 * Códigos universitarios: estudiantes 034 + 4 dígitos (0345679); administrativos 7 dígitos aleatorios.
 */
final class Codigos
{
    public function __construct(private Connection $db) {}

    public function estudiante(): string
    {
        return $this->generar(fn () => '034' . str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT));
    }

    public function administrativo(): string
    {
        return $this->generar(fn () => (string) random_int(1000000, 9999999));
    }

    private function generar(callable $f): string
    {
        for ($i = 0; $i < 50; $i++) {
            $codigo = $f();
            $existe = $this->db->fetchOne(
                'SELECT 1 FROM TV_USUARIO_ESTUDIANTE_CON_PRERREGISTRO WHERE UECP_CODIGOUNI = :c
                 UNION SELECT 1 FROM TV_USUARIO_ADMINISTRATIVO_CON_PRERREGISTRO WHERE UACP_CODIGOUNI = :c',
                ['c' => $codigo]
            );
            if ($existe === false) {
                return $codigo;
            }
        }
        throw new \RuntimeException('No fue posible generar un código único.');
    }
}
