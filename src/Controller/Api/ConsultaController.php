<?php
namespace App\Controller\Api;

use App\Entity\AreaDerecho;
use App\Entity\Asesor;
use App\Entity\Consulta;
use App\Entity\Coordinador;
use App\Entity\Practicante;
use App\Service\Contexto;
use App\Service\Eliminaciones;
use App\Service\Entrada;
use App\Service\Firmas;
use App\Service\NivelPermiso;
use App\Service\Notificador;
use App\Service\Solicitantes;
use App\Service\Sql;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Consultas: atenciones que no se convierten en caso (solo orientación o asuntos que el consultorio no puede atender).
 * El practicante la registra → el director(a) la revisa y decide si necesita un asesor → el asesor la revisa y la firma.
 * Si alguno la devuelve, el estudiante la corrige y vuelve a quien la devolvió.
 */
#[Route('/api/consultas')]
class ConsultaController extends ApiBase
{
    public const REVISION_DIRECTOR = 'REVISION_DIRECTOR';
    public const REVISION_ASESOR = 'REVISION_ASESOR';
    public const APROBADA = 'APROBADA';
    public const DEVUELTA = 'DEVUELTA';

    public function __construct(
        private Connection $db,
        private EntityManagerInterface $em,
        private Solicitantes $solicitantes,
        private Contexto $ctx,
        private Eliminaciones $eliminaciones,
        private Firmas $firmas,
        private Notificador $notificador,
    ) {}

    #[Route('', methods: ['GET'])]
    public function listar(Request $r): JsonResponse
    {
        $u = $this->exigir('CONSULTAS');
        $where = '1 = 1';
        $p = [];
        if ($u->acceso === 'PRA') {          // el abogado practicante ve las consultas que atendió
            $where = 'c.PRAC_ID = :p';
            $p['p'] = $this->ctx->exigirPracticante($u);
        } elseif ($u->acceso === 'ASE') {    // el abogado asesor, solo las que la dirección le asignó
            $where = 'c.ASES_ID = :p';
            $p['p'] = $this->ctx->exigirAsesor($u);
        }
        if ($estado = $r->query->get('estado')) {
            $where .= ' AND c.CONS_ESTADO = :e';
            $p['e'] = $estado;
        }
        if ($q = trim((string) $r->query->get('q', ''))) {
            $where .= ' AND (UPPER(' . Sql::nombre('s', 'SOLI') . ') LIKE :q OR s.SOLI_NRODI LIKE :q OR UPPER(c.CONS_DESCRIPCION) LIKE :q)';
            $p['q'] = '%' . mb_strtoupper($q) . '%';
        }
        return $this->json($this->db->fetchAllAssociative(
            'SELECT c.CONS_ID AS "id", c.CONS_FECHAREGI AS "fecha", c.CONS_DESCRIPCION AS "descripcion", c.CONS_ORIENTACION AS "orientacion",
                    c.CONS_MOTIVONOATENCION AS "motivo", c.ARDE_ID AS "areaId", ar.ARDE_NOMBRE AS "area", c.SOLI_ID AS "solicitanteId",
                    ' . Sql::nombre('s', 'SOLI') . ' AS "solicitante", s.SOLI_NRODI AS "documento", s.SOLI_CELULAR AS "celular",
                    ' . Sql::nombre('pe', 'UECP') . ' AS "practicante", c.CONS_ESTADO AS "estado", ' . Sql::nombre('ae', 'UACP') . ' AS "asesor"
               FROM CONSULTA c JOIN SOLICITANTE s ON s.SOLI_ID = c.SOLI_ID LEFT JOIN AREA_DERECHO ar ON ar.ARDE_ID = c.ARDE_ID
               ' . Sql::joinPracticante('c.PRAC_ID', 'pe') . ' ' . Sql::joinAdministrativo('ASESOR', 'ASES_ID', 'c.ASES_ID', 'ae') . "
              WHERE $where ORDER BY c.CONS_FECHAREGI DESC FETCH FIRST 300 ROWS ONLY", $p));
    }

    #[Route('/{id<\d+>}', methods: ['GET'])]
    public function ver(int $id): JsonResponse
    {
        $u = $this->exigir('CONSULTAS');
        $c = $this->cargar($id);
        $info = $this->db->fetchAssociative(
            'SELECT ' . Sql::nombre('pe', 'UECP') . ' AS "practicante", ' . Sql::nombre('ae', 'UACP') . ' AS "asesor", ' . Sql::nombre('ce', 'UACP') . ' AS "director"
               FROM CONSULTA c ' . Sql::joinPracticante('c.PRAC_ID', 'pe') . ' ' . Sql::joinAdministrativo('ASESOR', 'ASES_ID', 'c.ASES_ID', 'ae') . '
               ' . Sql::joinAdministrativo('COORDINADOR', 'COOR_ID', 'c.COOR_ID', 'ce') . ' WHERE c.CONS_ID = :i', ['i' => $id]);
        return $this->json([
            'id' => $c->id, 'descripcion' => $c->descripcion, 'orientacion' => $c->orientacion, 'motivo' => $c->motivoNoAtencion,
            'area' => $c->area?->id, 'fecha' => $c->fechaRegistro->format('Y-m-d H:i:s'),
            'solicitante' => $this->solicitantes->leer($c->solicitante->id),
            'estado' => $c->estado, 'devueltaPor' => $c->devueltaPor,
            'observacionesDirector' => $c->observacionesDirector, 'fechaDirector' => $c->fechaDirector?->format('Y-m-d H:i:s'),
            'observacionesAsesor' => $c->observacionesAsesor, 'fechaAsesor' => $c->fechaAsesor?->format('Y-m-d H:i:s'),
            'firmaAsesor' => Firmas::aDataUri($c->firmaAsesor),
            'acciones' => [
                'editar' => $this->puedeEditar($u->acceso, $c),
                'revisarDirector' => $u->esDirector() && $c->estado === self::REVISION_DIRECTOR,
                'revisarAsesor' => $u->acceso === 'ASE' && $c->estado === self::REVISION_ASESOR,
                'eliminar' => $this->puede('CONSULTAS', NivelPermiso::ELIMINAR) && !($u->acceso === 'PRA' && $c->estado === self::APROBADA),
            ],
        ] + $info);
    }

    private function puedeEditar(string $acceso, Consulta $c): bool
    {
        return match ($acceso) {
            'PRA' => $c->estado !== self::APROBADA,
            'ASE' => false,
            default => $this->puede('CONSULTAS', NivelPermiso::EDITAR) && $c->estado !== self::APROBADA,
        };
    }

    #[Route('', methods: ['POST'])]
    public function crear(Request $r): JsonResponse
    {
        $u = $this->exigir('CONSULTAS', NivelPermiso::AGREGAR);
        $pracId = $this->ctx->exigirPracticante($u);
        $d = $this->datos($r);

        $c = $this->em->wrapInTransaction(function () use ($d, $pracId) {
            $c = new Consulta();
            $c->solicitante = $this->solicitantes->guardar($d['solicitante'] ?? []);
            $c->practicante = $this->em->getReference(Practicante::class, $pracId);
            $c->fechaRegistro = new \DateTimeImmutable();
            $this->llenar($c, $d);
            $this->em->persist($c);
            $this->em->flush();
            return $c;
        });
        $this->notificador->notificar($this->notificador->directores(), 'Consulta pendiente de revisión',
            'Un practicante registró una consulta: ' . mb_substr($c->descripcion, 0, 200), "/consultas?id={$c->id}");
        return $this->json(['id' => $c->id, 'mensaje' => 'Consulta registrada. Quedó pendiente de la revisión de la dirección.'], 201);
    }

    #[Route('/{id<\d+>}', methods: ['PUT'])]
    public function editar(int $id, Request $r): JsonResponse
    {
        $u = $this->exigir('CONSULTAS');
        $c = $this->cargar($id);
        if (!$this->puedeEditar($u->acceso, $c)) {
            throw new AccessDeniedHttpException($c->estado === self::APROBADA ? 'La consulta ya fue aprobada y no se puede modificar.' : 'No puedes editar esta consulta.');
        }
        $d = $this->datos($r);
        $devuelta = $u->acceso === 'PRA' && $c->estado === self::DEVUELTA;
        $this->em->wrapInTransaction(function () use ($c, $d, $devuelta) {
            if (isset($d['solicitante'])) $c->solicitante = $this->solicitantes->guardar($d['solicitante']);
            $this->llenar($c, $d);
            if ($devuelta) $c->estado = $c->devueltaPor === 'ASESOR' && $c->asesor ? self::REVISION_ASESOR : self::REVISION_DIRECTOR;
            $this->em->flush();
        });
        if ($devuelta) {
            $dest = $c->estado === self::REVISION_ASESOR ? $this->notificador->codigoAsesor($c->asesor->id) : $this->notificador->directores();
            $this->notificador->notificar($dest ?? [], 'Consulta corregida', "El abogado practicante corrigió la consulta #$id. Necesita una nueva revisión.", "/consultas?id=$id");
            return $this->json(['mensaje' => 'Consulta corregida y enviada de nuevo a revisión.']);
        }
        return $this->json(['mensaje' => 'Consulta actualizada.']);
    }

    /** El director(a) revisa la consulta y decide si la debe revisar y firmar un asesor */
    #[Route('/{id<\d+>}/revision-director', methods: ['POST'])]
    public function revisionDirector(int $id, Request $r): JsonResponse
    {
        $u = $this->exigir('CONSULTAS', NivelPermiso::EDITAR);
        if (!$u->esDirector()) throw new AccessDeniedHttpException('Solo el director(a) revisa las consultas.');
        $coorId = $this->ctx->exigirCoordinador($u);
        $c = $this->cargar($id);
        if ($c->estado !== self::REVISION_DIRECTOR) throw new ConflictHttpException('La consulta no está pendiente de la revisión de la dirección.');
        $d = $this->datos($r);
        $vobo = Entrada::opcion($d, 'vobo', ['SI', 'NO'], true, '¿Aprueba la consulta?');
        $c->observacionesDirector = Entrada::texto($d, 'observaciones', 1500, $vobo === 'NO', 'Observaciones');
        $c->director = $this->em->getReference(Coordinador::class, $coorId);
        $c->fechaDirector = new \DateTimeImmutable();
        $estudiante = $this->notificador->codigoPracticante($c->practicante->id);

        if ($vobo === 'NO') {
            $c->estado = self::DEVUELTA;
            $c->devueltaPor = 'DIRECTOR';
            $this->em->flush();
            $this->notificador->notificar($estudiante, 'Consulta devuelta por la dirección', "Consulta #$id: {$c->observacionesDirector}", "/consultas?id=$id");
            return $this->json(['mensaje' => 'Consulta devuelta al abogado practicante.']);
        }

        if (Entrada::siNo($d, 'requiereAsesor', true, '¿Necesita la revisión de un abogado asesor?') === 'SI') {
            $asesId = Entrada::entero($d, 'asesor') ?? Entrada::error('Selecciona el abogado asesor que revisará la consulta.');
            if (!$this->db->fetchOne('SELECT 1 FROM ASESOR WHERE ASES_ID = :a AND ASES_ACTIVO = 1', ['a' => $asesId])) throw new ConflictHttpException('El abogado asesor seleccionado no está activo.');
            $c->asesor = $this->em->getReference(Asesor::class, $asesId);
            $c->estado = self::REVISION_ASESOR;
            $this->em->flush();
            $this->notificador->notificar($this->notificador->codigoAsesor($asesId), 'Consulta para revisar y firmar',
                'La dirección te asignó una consulta: ' . mb_substr($c->descripcion, 0, 200), "/consultas?id=$id");
            $this->notificador->notificar($estudiante, 'La dirección revisó tu consulta', "La consulta #$id pasó a revisión de un abogado asesor.", "/consultas?id=$id", false);
            return $this->json(['mensaje' => 'Consulta revisada y enviada al abogado asesor.']);
        }
        $c->asesor = null;
        $c->estado = self::APROBADA;
        $this->em->flush();
        $this->notificador->notificar($estudiante, 'Consulta aprobada', "La dirección aprobó la consulta #$id.", "/consultas?id=$id");
        return $this->json(['mensaje' => 'Consulta aprobada.']);
    }

    /** El asesor designado la revisa y la firma (o la devuelve) */
    #[Route('/{id<\d+>}/revision-asesor', methods: ['POST'])]
    public function revisionAsesor(int $id, Request $r): JsonResponse
    {
        $u = $this->exigir('CONSULTAS', NivelPermiso::EDITAR);
        $asesId = $this->ctx->exigirAsesor($u);
        $c = $this->cargar($id);
        if ($c->asesor?->id !== $asesId) throw new AccessDeniedHttpException('Solo el abogado asesor designado puede revisar esta consulta.');
        if ($c->estado !== self::REVISION_ASESOR) throw new ConflictHttpException('La consulta no está pendiente de tu revisión.');
        $d = $this->datos($r);
        $vobo = Entrada::opcion($d, 'vobo', ['SI', 'NO'], true, 'Visto bueno');
        $c->observacionesAsesor = Entrada::texto($d, 'observaciones', 1500, $vobo === 'NO', 'Observaciones');
        $c->fechaAsesor = new \DateTimeImmutable();
        $c->firmaAsesor = $this->firmas->decodificar($d['firma'] ?? null, $vobo === 'SI', 'del abogado asesor');
        $c->estado = $vobo === 'SI' ? self::APROBADA : self::DEVUELTA;
        $c->devueltaPor = $vobo === 'SI' ? null : 'ASESOR';
        $this->em->flush();
        $estudiante = $this->notificador->codigoPracticante($c->practicante->id);
        if ($vobo === 'SI') {
            $this->notificador->notificar($estudiante, 'Consulta aprobada y firmada', "El abogado asesor aprobó y firmó la consulta #$id.", "/consultas?id=$id");
            $this->notificador->notificar($this->notificador->directores(), 'Consulta firmada por el abogado asesor', "El abogado asesor aprobó la consulta #$id.", "/consultas?id=$id", false);
        } else {
            $this->notificador->notificar($estudiante, 'Consulta devuelta por el abogado asesor', "Consulta #$id: {$c->observacionesAsesor}", "/consultas?id=$id");
        }
        return $this->json(['mensaje' => $vobo === 'SI' ? 'Consulta aprobada y firmada.' : 'Consulta devuelta al abogado practicante.']);
    }

    #[Route('/{id<\d+>}', methods: ['DELETE'])]
    public function eliminar(int $id): JsonResponse
    {
        $u = $this->exigir('CONSULTAS', NivelPermiso::ELIMINAR);
        $c = $this->cargar($id);
        if ($u->acceso === 'PRA' && $c->estado === self::APROBADA) throw new ConflictHttpException('La consulta ya fue aprobada: no se puede eliminar.');
        $this->em->wrapInTransaction(function () use ($u, $c, $id) {
            $this->eliminaciones->registrar($u, 'CONSULTA', $id,
                'Eliminó la consulta del ' . $c->fechaRegistro->format('d/m/Y h:i a') . ': ' . mb_substr($c->descripcion, 0, 300),
                null, $c->solicitante->id, [
                    'fecha' => $c->fechaRegistro->format('Y-m-d H:i'), 'descripcion' => $c->descripcion, 'orientacion' => $c->orientacion,
                    'motivo' => $c->motivoNoAtencion, 'area' => $c->area?->id, 'practicante' => $c->practicante->id, 'estado' => $c->estado,
                ]);
            $this->em->remove($c);
            $this->em->flush();
        });
        return $this->json(['mensaje' => 'Consulta eliminada. Queda registrada en el historial del solicitante.']);
    }

    private function llenar(Consulta $c, array $d): void
    {
        $c->descripcion = Entrada::texto($d, 'descripcion', 1500, true, 'Descripción de la consulta');
        $c->orientacion = Entrada::texto($d, 'orientacion', 1500);
        $c->motivoNoAtencion = Entrada::texto($d, 'motivo', 500);
        $c->area = $this->solicitantes->ref(AreaDerecho::class, $d['area'] ?? null, false, 'Área');
    }

    /** Carga la consulta si el usuario puede verla */
    private function cargar(int $id): Consulta
    {
        $u = $this->usuario();
        $c = $this->em->find(Consulta::class, $id) ?? throw $this->createNotFoundException('Consulta no encontrada.');
        $suya = match ($u->acceso) {
            'PRA' => $c->practicante->id === $this->ctx->exigirPracticante($u),
            'ASE' => $c->asesor?->id === $this->ctx->exigirAsesor($u),
            default => true,
        };
        if (!$suya) throw new AccessDeniedHttpException('No tienes acceso a esta consulta.');
        return $c;
    }
}
