<?php
namespace App\Service;

use App\Security\SialegUser;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Traduce el usuario en sesión a su registro de rol (PRACTICANTE, ASESOR, COORDINADOR...).
 */
final class Contexto
{
    private array $cache = [];

    public function __construct(private Connection $db) {}

    public function practicanteId(SialegUser $u): ?int
    {
        // Pasada su fecha de salida deja de actuar como practicante, aunque el scheduler aún no lo haya inactivado
        return $this->buscar('PRACTICANTE', 'PRAC', 'UECP_CODIGOUNI', $u->codigoUni, ' AND (PRAC_FECHAFIN IS NULL OR PRAC_FECHAFIN >= TRUNC(SYSDATE))');
    }

    public function asesorId(SialegUser $u): ?int
    {
        return $this->buscar('ASESOR', 'ASES', 'UACP_CODIGOUNI', $u->codigoUni);
    }

    public function coordinadorId(SialegUser $u): ?int
    {
        return $this->buscar('COORDINADOR', 'COOR', 'UACP_CODIGOUNI', $u->codigoUni);
    }

    public function convenioId(SialegUser $u): ?int
    {
        return $this->buscar('COORDINADOR_CONVENIO', 'COCO', 'UACP_CODIGOUNI', $u->codigoUni);
    }

    public function exigirConvenio(SialegUser $u): int
    {
        return $this->convenioId($u) ?? throw new AccessDeniedHttpException('Tu usuario no está registrado como coordinador(a) de convenio activo.');
    }

    public function exigirPracticante(SialegUser $u): int
    {
        return $this->practicanteId($u) ?? throw new AccessDeniedHttpException('Tu usuario no está registrado como abogado practicante activo.');
    }

    public function exigirAsesor(SialegUser $u): int
    {
        return $this->asesorId($u) ?? throw new AccessDeniedHttpException('Tu usuario no está registrado como abogado asesor activo.');
    }

    public function exigirCoordinador(SialegUser $u): int
    {
        return $this->coordinadorId($u) ?? throw new AccessDeniedHttpException('Tu usuario no está registrado como director(a) del consultorio.');
    }

    /** Áreas del derecho que atiende el asesor */
    public function areasAsesor(int $asesId): array
    {
        return $this->db->fetchFirstColumn('SELECT ARDE_ID FROM AREA_DERECHO_ASESOR WHERE ASES_ID = :a', ['a' => $asesId]);
    }

    private function buscar(string $tabla, string $p, string $col, string $codigo, string $extra = ''): ?int
    {
        $k = "$tabla:$codigo";
        if (!array_key_exists($k, $this->cache)) {
            $v = $this->db->fetchOne("SELECT {$p}_ID FROM $tabla WHERE $col = :c AND {$p}_ACTIVO = 1$extra", ['c' => $codigo]);
            $this->cache[$k] = $v === false ? null : (int) $v;
        }
        return $this->cache[$k];
    }
}
