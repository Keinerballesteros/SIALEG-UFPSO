<?php
namespace App\Service;

use App\Security\SialegUser;
use Doctrine\DBAL\Connection;

/**
 * Historial de eliminaciones (qué se eliminó, quién y cuándo) y papelera de anexos.
 * Los anexos nunca se borran físicamente: quedan como respaldo y se pueden restaurar.
 */
final class Eliminaciones
{
    /** Columnas de ANEXO que lo vinculan a un registro que se puede eliminar */
    private const VINCULOS = ['AAPR_ID', 'CONC_ID', 'AUDI_ID', 'PROC_ID', 'CICA_ID'];

    public function __construct(private Connection $db) {}

    public function registrar(SialegUser $u, string $tipo, string|int $referencia, string $descripcion,
                              ?string $caso = null, ?int $solicitante = null, array $datos = []): void
    {
        $json = $datos ? json_encode($datos, JSON_UNESCAPED_UNICODE) : null;
        $this->db->executeStatement(
            'INSERT INTO REGISTRO_ELIMINACION (REEL_ID, CASO_RADICADO, SOLI_ID, REEL_TIPO, REEL_REFERENCIA, REEL_DESCRIPCION, REEL_DATOS,
                                               REEL_CODIGOUNI, REEL_NOMBRE, REEL_FECHA)
             VALUES (SEQ_REGISTRO_ELIMINACION.NEXTVAL, :caso, :soli, :tipo, :ref, :descr, :datos, :cod, :nom, SYSTIMESTAMP)',
            [
                'caso' => $caso, 'soli' => $solicitante, 'tipo' => $tipo, 'ref' => (string) $referencia,
                'descr' => mb_substr($descripcion, 0, 1000),
                // Se limita a 3.900 caracteres para enviarlo como texto a la columna CLOB
                'datos' => $json !== null ? mb_substr($json, 0, 3900) : null,
                'cod' => $u->codigoUni, 'nom' => mb_substr($u->nombre, 0, 200),
            ]
        );
    }

    /**
     * Manda a la papelera los anexos vinculados a un registro que se va a eliminar (actuación, conciliación, audiencia, proceso)
     * y quita el vínculo para que la eliminación no choque con la llave foránea. Los archivos siguen en el expediente como respaldo.
     */
    public function anexosAPapelera(SialegUser $u, string $columna, string|int $valor, string $origen): int
    {
        if (!in_array($columna, self::VINCULOS, true)) {
            throw new \InvalidArgumentException("Columna de vínculo no válida: $columna");
        }
        $n = $this->db->executeStatement(
            "UPDATE ANEXO SET ANEX_ELIMINADO = 1, ANEX_FECHAELIMINACION = SYSTIMESTAMP, ANEX_ELIMINADOPOR = :u,
                    ANEX_DESCRIPCION = SUBSTR(ANEX_DESCRIPCION || ' (de ' || :o || ')', 1, 500)
              WHERE $columna = :v AND ANEX_ELIMINADO = 0",
            ['u' => $u->codigoUni, 'o' => $origen, 'v' => $valor]
        );
        $this->db->executeStatement("UPDATE ANEXO SET $columna = NULL WHERE $columna = :v", ['v' => $valor]);
        return $n;
    }

    /** Eliminaciones registradas de un caso o de un solicitante (sin la copia JSON) */
    public function listar(?string $caso, ?int $solicitante = null): array
    {
        return $this->db->fetchAllAssociative(
            'SELECT REEL_ID AS "id", REEL_TIPO AS "tipo", REEL_REFERENCIA AS "referencia", REEL_DESCRIPCION AS "descripcion",
                    REEL_NOMBRE AS "usuario", REEL_CODIGOUNI AS "codigo", REEL_FECHA AS "fecha"
               FROM REGISTRO_ELIMINACION
              WHERE (CASO_RADICADO = :c) OR (:s IS NOT NULL AND SOLI_ID = :s)
              ORDER BY REEL_FECHA DESC, REEL_ID DESC',
            ['c' => $caso, 's' => $solicitante]
        );
    }
}
