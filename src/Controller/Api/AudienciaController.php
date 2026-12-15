<?php
namespace App\Controller\Api;

use App\Service\Eliminaciones;
use App\Entity as E;
use App\Service\Audiencias;
use App\Service\Casos;
use App\Service\Contexto;
use App\Service\Entrada;
use App\Service\NivelPermiso;
use App\Service\Notificador;
use App\Service\Solicitantes;
use App\Service\Sql;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Audiencias del caso: se programan, se notifican (app + correo) y, después de realizadas, se adjunta el acta o la grabación.
 */
#[Route('/api')]
class AudienciaController extends ApiBase
{
    public const ESTADOS = ['PROGRAMADA', 'REALIZADA', 'APLAZADA', 'CANCELADA'];

    public function __construct(
        private Connection $db,
        private EntityManagerInterface $em,
        private Casos $casos,
        private Contexto $ctx,
        private Solicitantes $sol,
        private Notificador $notificador,
        private Audiencias $audiencias,
        private Eliminaciones $eliminaciones,
    ) {}

    #[Route('/audiencias', methods: ['GET'])]
    public function listar(Request $r): JsonResponse
    {
        $u = $this->exigir('AUDIENCIAS');
        $where = ['1 = 1'];
        $p = [];
        if ($u->acceso === 'PRA') {
            $where[] = 'x.PRAC_ID = :yo';
            $p['yo'] = $this->ctx->exigirPracticante($u);
        } elseif ($u->acceso === 'ASE') {
            $where[] = 'x.ASES_ID = :yo';
            $p['yo'] = $this->ctx->exigirAsesor($u);
        }
        $vista = $r->query->get('vista', 'proximas');
        if ($vista === 'proximas') {
            $where[] = "a.AUDI_ESTADO = 'PROGRAMADA' AND a.AUDI_FECHA >= TRUNC(SYSDATE)";
        } elseif ($vista === 'pendientes') {   // ya pasaron y no tienen resultado
            $where[] = "a.AUDI_ESTADO = 'PROGRAMADA' AND a.AUDI_FECHA < SYSDATE";
        }
        $filas = $this->db->fetchAllAssociative(
            'SELECT a.AUDI_ID AS "id", a.AUDI_FECHA AS "fecha", a.AUDI_LUGAR AS "lugar", a.AUDI_DESCRIPCION AS "descripcion",
                    a.AUDI_ESTADO AS "estado", a.AUDI_RESULTADO AS "resultado", ' . Sql::tipoAudiencia('a', 't') . ' AS "tipo", a.CASO_RADICADO AS "caso",
                    (SELECT ' . Sql::proceso('pr') . ' FROM PROCESO pr WHERE pr.PROC_ID = a.PROC_ID) AS "proceso", ' . Sql::nombre('s', 'SOLI') . ' AS "solicitante", ' . Sql::nombre('pe', 'UECP') . ' AS "practicante",
                    ' . Sql::nombre('ae', 'UACP') . ' AS "asesor", ar.ARDE_NOMBRE AS "area",
                    (SELECT COUNT(*) FROM ANEXO z WHERE z.AUDI_ID = a.AUDI_ID AND z.ANEX_ELIMINADO = 0) AS "anexos"
               FROM AUDIENCIA a JOIN TIPO_AUDIENCIA t ON t.TIAU_ID = a.TIAU_ID
               JOIN CASO c ON c.CASO_RADICADO = a.CASO_RADICADO JOIN AREA_DERECHO ar ON ar.ARDE_ID = c.ARDE_ID
               JOIN ACTA_REPARTO_ENTREVISTA ac ON ac.ACRE_RADICADO = c.ACRE_RADICADO JOIN SOLICITANTE s ON s.SOLI_ID = ac.SOLI_ID
               LEFT JOIN ASIGNACION_CASO x ON x.CASO_RADICADO = c.CASO_RADICADO AND x.ASCA_ACTIVA = 1
               ' . Sql::joinPracticante('x.PRAC_ID', 'pe') . ' ' . Sql::joinAdministrativo('ASESOR', 'ASES_ID', 'x.ASES_ID', 'ae') . '
              WHERE ' . implode(' AND ', $where) . ' ORDER BY a.AUDI_FECHA ' . ($vista === 'proximas' ? 'ASC' : 'DESC') . ' FETCH FIRST 300 ROWS ONLY', $p);
        return $this->json($filas);
    }

    #[Route('/casos/{rad}/audiencias', methods: ['POST'], requirements: ['rad' => 'ACCJD\d{12}'])]
    public function crear(string $rad, Request $r): JsonResponse
    {
        $u = $this->exigir('AUDIENCIAS', NivelPermiso::AGREGAR);
        $f = $this->casos->exigirPracticanteAsignado($u, $rad);
        $d = $this->datos($r);
        $a = new E\Audiencia();
        $a->caso = $this->em->getReference(E\Caso::class, $rad);
        $a->practicante = $this->em->getReference(E\Practicante::class, (int) $f['PRAC_ASIGNADO']);
        $a->estado = 'PROGRAMADA';
        $this->llenar($a, $d, $rad);
        $this->em->persist($a);
        $this->em->flush();

        $this->audiencias->notificarProgramacion($a->id, 'Audiencia programada');
        return $this->json(['id' => $a->id, 'mensaje' => 'Audiencia programada. Se notificó al abogado practicante, al abogado asesor y a la dirección.'], 201);
    }

    #[Route('/audiencias/{id<\d+>}', methods: ['PUT'])]
    public function editar(int $id, Request $r): JsonResponse
    {
        $u = $this->exigir('AUDIENCIAS', NivelPermiso::EDITAR);
        $a = $this->em->find(E\Audiencia::class, $id) ?? throw $this->createNotFoundException('Audiencia no encontrada.');
        $this->casos->exigirPracticanteAsignado($u, $a->caso->id, false);
        $d = $this->datos($r);
        $fechaAntes = $a->fecha;
        $estado = Entrada::opcion($d, 'estado', self::ESTADOS, false, 'Estado') ?? $a->estado;
        if (isset($d['fecha']) || isset($d['tipo'])) {
            $this->llenar($a, $d + ['tipo' => $a->tipo->id, 'tipoOtro' => $a->tipoOtro, 'descripcion' => $a->descripcion], $a->caso->id, $estado !== 'PROGRAMADA');
        }
        $a->estado = $estado;
        $a->resultado = Entrada::texto($d, 'resultado', 1500, $estado === 'REALIZADA', 'Resultado de la audiencia') ?? $a->resultado;
        if ($a->fecha != $fechaAntes) {           // reprogramada: se vuelven a enviar los recordatorios
            $a->recordatorio1d = $a->recordatorio3d = false;
        }
        $this->em->flush();
        if ($a->fecha != $fechaAntes && $estado === 'PROGRAMADA') {
            $this->audiencias->notificarProgramacion($a->id, 'Audiencia reprogramada');
        }
        return $this->json(['mensaje' => 'Audiencia actualizada.']);
    }

    #[Route('/audiencias/{id<\d+>}', methods: ['DELETE'])]
    public function eliminar(int $id): JsonResponse
    {
        $u = $this->exigir('AUDIENCIAS', NivelPermiso::ELIMINAR);
        $a = $this->em->find(E\Audiencia::class, $id) ?? throw $this->createNotFoundException('Audiencia no encontrada.');
        $this->casos->exigirPracticanteAsignado($u, $a->caso->id);
        if ($this->db->fetchOne('SELECT COUNT(*) FROM ANEXO WHERE AUDI_ID = :i AND ANEX_ELIMINADO = 0', ['i' => $id]) > 0) {
            throw new AccessDeniedHttpException('La audiencia tiene anexos: márcala como cancelada en lugar de eliminarla.');
        }
        $this->em->wrapInTransaction(function () use ($u, $a, $id) {
            $tipo = $a->tipo->id === 'OTR' && $a->tipoOtro ? $a->tipoOtro : $a->tipo->nombre;
            $this->eliminaciones->registrar($u, 'AUDIENCIA', $id, "Eliminó la audiencia «{$tipo}» programada para el " . $a->fecha->format('d/m/Y h:i a') . '.',
                $a->caso->id, null, ['tipo' => $tipo, 'fecha' => $a->fecha->format('Y-m-d H:i'), 'lugar' => $a->lugar, 'descripcion' => $a->descripcion, 'estado' => $a->estado]);
            $this->eliminaciones->anexosAPapelera($u, 'AUDI_ID', $id, 'audiencia eliminada');
            $this->em->remove($a);
            $this->em->flush();
        });
        return $this->json(['mensaje' => 'Audiencia eliminada. Queda registrada en el historial del caso.']);
    }

    private function llenar(E\Audiencia $a, array $d, string $rad, bool $permitirPasada = false): void
    {
        $a->tipo = $this->sol->ref(E\TipoAudiencia::class, $d['tipo'] ?? null, true, 'Tipo de audiencia');
        $a->tipoOtro = $a->tipo->id === 'OTR' ? Entrada::texto($d, 'tipoOtro', 200, true, '¿Cuál audiencia o diligencia?') : null;
        $a->fecha = Entrada::fecha($d, 'fecha', true, 'Fecha y hora');
        if (!$permitirPasada && $a->fecha < new \DateTimeImmutable('-1 hour')) Entrada::error('La audiencia debe programarse en una fecha futura.');
        $a->lugar = Entrada::texto($d, 'lugar', 300);
        $a->descripcion = Entrada::texto($d, 'descripcion', 500, true, 'Descripción');
        $proc = $d['proceso'] ?? null;
        $a->proceso = $proc ? $this->em->find(E\Proceso::class, (int) $proc) : null;
        if ($a->proceso && $a->proceso->caso->id !== $rad) Entrada::error('El proceso no pertenece al caso.');
    }
}
