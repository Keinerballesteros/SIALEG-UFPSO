<?php
namespace App\Controller\Api;

use App\Service\Casos;
use App\Service\NivelPermiso;
use App\Service\Solicitantes;
use App\Service\Sql;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/solicitantes')]
class SolicitanteController extends ApiBase
{
    public function __construct(private Connection $db, private Solicitantes $solicitantes, private \App\Service\Eliminaciones $eliminaciones) {}

    #[Route('', methods: ['GET'])]
    public function listar(Request $r): JsonResponse
    {
        $this->exigir('SOLICITANTES');
        $q = '%' . mb_strtoupper(trim((string) $r->query->get('q', ''))) . '%';
        $filas = $this->db->fetchAllAssociative(
            'SELECT s.SOLI_ID AS "id", ' . Sql::nombre('s', 'SOLI') . ' AS "nombre", s.TIDO_ID AS "tipoDocumento", s.SOLI_NRODI AS "documento",
                    s.SOLI_CELULAR AS "celular", s.SOLI_EMAIL AS "email", m.MUNI_NOMBRE AS "municipio", s.SOLI_FECHAREGI AS "fechaRegistro",
                    (SELECT COUNT(*) FROM CONSULTA c WHERE c.SOLI_ID = s.SOLI_ID) AS "consultas",
                    (SELECT COUNT(*) FROM ACTA_REPARTO_ENTREVISTA a WHERE a.SOLI_ID = s.SOLI_ID) AS "casos"
               FROM SOLICITANTE s LEFT JOIN TVM_MUNICIPIO m ON m.MUNI_ID = s.MUNI_ID
              WHERE UPPER(' . Sql::nombre('s', 'SOLI') . ') LIKE :q OR s.SOLI_NRODI LIKE :q
              ORDER BY s.SOLI_FECHAREGI DESC FETCH FIRST 300 ROWS ONLY', ['q' => $q]);
        return $this->json($filas);
    }

    /** Búsqueda por documento al registrar una consulta o una entrevista */
    #[Route('/documento/{nrodi}', methods: ['GET'])]
    public function porDocumento(string $nrodi): JsonResponse
    {
        if (!$this->puede('CONSULTAS', NivelPermiso::AGREGAR) && !$this->puede('ENTREVISTAS', NivelPermiso::AGREGAR) && !$this->puede('SOLICITANTES')) {
            throw new AccessDeniedHttpException('No tienes permiso para consultar solicitantes.');
        }
        $id = $this->solicitantes->idPorDocumento($nrodi);
        return $this->json($id ? $this->solicitantes->leer($id) : null);
    }

    #[Route('/{id<\d+>}', methods: ['GET'])]
    public function ver(int $id): JsonResponse
    {
        $this->exigir('SOLICITANTES');
        $datos = $this->solicitantes->leer($id);
        $datos['consultas'] = $this->db->fetchAllAssociative(
            'SELECT c.CONS_ID AS "id", c.CONS_FECHAREGI AS "fecha", c.CONS_DESCRIPCION AS "descripcion", ar.ARDE_NOMBRE AS "area",
                    ' . Sql::nombre('pe', 'UECP') . ' AS "practicante"
               FROM CONSULTA c LEFT JOIN AREA_DERECHO ar ON ar.ARDE_ID = c.ARDE_ID ' . Sql::joinPracticante('c.PRAC_ID', 'pe') . '
              WHERE c.SOLI_ID = :i ORDER BY c.CONS_FECHAREGI DESC', ['i' => $id]);
        $casos = $this->db->fetchAllAssociative(
            'SELECT c.CASO_RADICADO AS "radicado", c.CASO_ESTADO AS "estado", c.CASO_FECHAREGI AS "fecha", ar.ARDE_NOMBRE AS "area"
               FROM CASO c JOIN ACTA_REPARTO_ENTREVISTA a ON a.ACRE_RADICADO = c.ACRE_RADICADO JOIN AREA_DERECHO ar ON ar.ARDE_ID = c.ARDE_ID
              WHERE a.SOLI_ID = :i ORDER BY c.CASO_FECHAREGI DESC', ['i' => $id]);
        $datos['casos'] = array_map(fn ($c) => $c + ['estadoTexto' => Casos::ETIQUETAS[$c['estado']] ?? $c['estado']], $casos);
        // Consultas eliminadas (con fecha, hora y quién)
        $datos['eliminaciones'] = $this->eliminaciones->listar(null, $id);
        return $this->json($datos);
    }
}
