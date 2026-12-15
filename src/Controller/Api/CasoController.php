<?php
namespace App\Controller\Api;

use App\Service\Eliminaciones;
use App\Entity as E;
use App\Service\Alertas;
use App\Service\Anexos;
use App\Service\Casos;
use App\Service\Contexto;
use App\Service\Contrapartes;
use App\Service\Documentos;
use App\Service\Entrada;
use App\Service\ExpedienteCompleto;
use App\Service\Expedientes;
use App\Service\NivelPermiso;
use App\Service\Notificador;
use App\Service\Solicitantes;
use App\Service\Sql;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
class CasoController extends ApiBase
{
    public function __construct(
        private Connection $db,
        private EntityManagerInterface $em,
        private Casos $casos,
        private Contexto $ctx,
        private Contrapartes $contrapartes,
        private Solicitantes $sol,
        private Notificador $notificador,
        private Documentos $documentos,
        private Expedientes $expedientes,
        private Anexos $anexos,
        private Eliminaciones $eliminaciones,
        private Alertas $alertas,
        private ExpedienteCompleto $expedienteCompleto,
    ) {}

    #[Route('/casos', methods: ['GET'])]
    public function listar(Request $r): JsonResponse
    {
        $u = $this->exigir('CASOS');
        $where = ["c.CASO_ESTADO IN ('EN_TRAMITE', 'SUSPENDIDO', 'SOLICITUD_CIERRE', 'CERRADO')"];
        $p = [];
        if ($u->acceso === 'PRA') {
            $where[] = 'x.PRAC_ID = :yo';
            $p['yo'] = $this->ctx->exigirPracticante($u);
        } elseif ($u->acceso === 'ASE') {
            $where[] = 'x.ASES_ID = :yo';
            $p['yo'] = $this->ctx->exigirAsesor($u);
        }
        if ($estado = $r->query->get('estado')) {
            $where[] = 'c.CASO_ESTADO = :e';
            $p['e'] = $estado;
        }
        if ($r->query->get('cambioArea')) {
            $where[] = "EXISTS (SELECT 1 FROM CAMBIO_AREA_CASO z WHERE z.CASO_RADICADO = c.CASO_RADICADO AND z.CAAC_ESTADO = 'PENDIENTE')";
        }
        if ($area = $r->query->get('area')) {
            $where[] = 'c.ARDE_ID = :a';
            $p['a'] = $area;
        }
        if ($q = trim((string) $r->query->get('q', ''))) {
            $where[] = '(UPPER(' . Sql::nombre('s', 'SOLI') . ') LIKE :q OR s.SOLI_NRODI LIKE :q OR c.CASO_RADICADO LIKE :q
                         OR EXISTS (SELECT 1 FROM PROCESO pr WHERE pr.CASO_RADICADO = c.CASO_RADICADO AND pr.PROC_RADICADO LIKE :q))';
            $p['q'] = '%' . mb_strtoupper($q) . '%';
        }
        $filas = $this->db->fetchAllAssociative(
            'SELECT c.CASO_RADICADO AS "radicado", c.CASO_FECHAREGI AS "fecha", c.CASO_ESTADO AS "estado", ar.ARDE_NOMBRE AS "area",
                    ' . Sql::nombre('s', 'SOLI') . ' AS "solicitante", s.SOLI_NRODI AS "documento",
                    ' . Sql::nombre('pe', 'UECP') . ' AS "practicante", ' . Sql::nombre('ae', 'UACP') . ' AS "asesor",
                    (SELECT COUNT(*) FROM ACTUACION_ADICIONAL_PROCESO z WHERE z.CASO_RADICADO = c.CASO_RADICADO AND z.AAPR_ESTADO = \'PENDIENTE\') AS "pendientes",
                    (SELECT COUNT(*) FROM ACTUACION_ADICIONAL_PROCESO z WHERE z.CASO_RADICADO = c.CASO_RADICADO AND z.AAPR_ESTADO = \'DEVUELTA\') AS "devueltos",
                    (SELECT MAX(z.CICA_ESTADO) FROM CIERRE_CASO z WHERE z.CASO_RADICADO = c.CASO_RADICADO AND z.CICA_ESTADO IN (\'REVISION_ASESOR\', \'REVISION_DIRECTOR\')) AS "cierreRevision",
                    (SELECT MIN(z.AUDI_FECHA) FROM AUDIENCIA z WHERE z.CASO_RADICADO = c.CASO_RADICADO AND z.AUDI_ESTADO = \'PROGRAMADA\' AND z.AUDI_FECHA >= SYSDATE) AS "proximaAudiencia",
                    (SELECT MAX(d.ARDE_NOMBRE) FROM CAMBIO_AREA_CASO z JOIN AREA_DERECHO d ON d.ARDE_ID = z.ARDE_IDDESTINO
                      WHERE z.CASO_RADICADO = c.CASO_RADICADO AND z.CAAC_ESTADO = \'PENDIENTE\') AS "cambioAreaPendiente"
               FROM CASO c JOIN ACTA_REPARTO_ENTREVISTA a ON a.ACRE_RADICADO = c.ACRE_RADICADO
               JOIN SOLICITANTE s ON s.SOLI_ID = a.SOLI_ID JOIN AREA_DERECHO ar ON ar.ARDE_ID = c.ARDE_ID
               LEFT JOIN ASIGNACION_CASO x ON x.CASO_RADICADO = c.CASO_RADICADO AND x.ASCA_ACTIVA = 1
               ' . Sql::joinPracticante('x.PRAC_ID', 'pe') . ' ' . Sql::joinAdministrativo('ASESOR', 'ASES_ID', 'x.ASES_ID', 'ae') . '
              WHERE ' . implode(' AND ', $where) . ' ORDER BY c.CASO_FECHAREGI DESC FETCH FIRST 500 ROWS ONLY', $p);
        return $this->json(array_map(fn ($f) => $f + ['estadoTexto' => Casos::ETIQUETAS[$f['estado']] ?? $f['estado']], $filas));
    }

    #[Route('/casos/{rad}', methods: ['GET'], requirements: ['rad' => 'ACCJD\d{12}'])]
    public function ver(string $rad): JsonResponse
    {
        $u = $this->exigir('CASOS');
        return $this->json($this->casos->detalle($rad, $u));
    }

    /** Practicante asignado o dirección */
    private function exigirGestion(string $rad): array
    {
        $u = $this->exigir('CASOS', NivelPermiso::EDITAR);
        $f = $this->casos->fila($rad);
        $rel = $this->casos->relacion($u, $f);
        if (!in_array($rel, ['PRACTICANTE', 'DIRECTOR'], true)) {
            throw new AccessDeniedHttpException('Solo el abogado practicante asignado o la dirección pueden modificar el caso.');
        }
        $this->casos->exigirEstado($f, Casos::ACTIVOS);
        return $f;
    }

    #[Route('/casos/{rad}/contrapartes', methods: ['PUT'], requirements: ['rad' => 'ACCJD\d{12}'])]
    public function contrapartes(string $rad, Request $r): JsonResponse
    {
        $this->exigirGestion($rad);
        $d = $this->datos($r);
        $u = $this->usuario();
        $this->em->wrapInTransaction(fn () => $this->contrapartes->sincronizar($this->em->find(E\Caso::class, $rad), (array) ($d['contrapartes'] ?? []), $u));
        return $this->json(['mensaje' => 'Contrapartes actualizadas.', 'contrapartes' => $this->casos->contrapartes($rad)]);
    }

    #[Route('/casos/{rad}/procesos', methods: ['POST'], requirements: ['rad' => 'ACCJD\d{12}'])]
    public function agregarProceso(string $rad, Request $r): JsonResponse
    {
        $this->exigirGestion($rad);
        $u = $this->usuario();
        $d = $this->datos($r);
        $p = new E\Proceso();
        $p->caso = $this->em->getReference(E\Caso::class, $rad);
        $this->llenarProceso($p, $d);

        $archivos = array_values(array_filter((array) ($r->files->get('archivos') ?? [])));
        $this->em->wrapInTransaction(function () use ($p, $archivos, $u, $d) {
            $this->em->persist($p);
            $this->em->flush();
            foreach ($archivos as $archivo) {
                $this->anexos->guardar($archivo, $u, (string) ($d['tipoAnexo'] ?? 'DEMANDA'), (string) ($d['descripcionAnexo'] ?? ''), ['caso' => $p->caso, 'proceso' => $p]);
            }
            $this->em->flush();
        });
        $this->alertas->cumplir($rad, 'PROCESO');
        $n = count($archivos);
        return $this->json(['mensaje' => 'Proceso judicial registrado' . ($n ? " con $n archivo(s)" : '') . '.'], 201);
    }

    /** Corrige el proceso (por ejemplo, para agregar el radicado) mientras ninguna actuación suya esté firmada */
    #[Route('/casos/{rad}/procesos/{id<\d+>}', methods: ['PUT'], requirements: ['rad' => 'ACCJD\d{12}'])]
    public function editarProceso(string $rad, int $id, Request $r): JsonResponse
    {
        $this->exigirGestion($rad);
        $p = $this->proceso($rad, $id);
        $this->exigirSinFirmar($id);
        $this->llenarProceso($p, $this->datos($r));
        $this->em->flush();
        return $this->json(['mensaje' => 'Proceso actualizado.']);
    }

    private function exigirSinFirmar(int $proceso): void
    {
        if ($this->db->fetchOne("SELECT COUNT(*) FROM ACTUACION_ADICIONAL_PROCESO WHERE PROC_ID = :p AND AAPR_ESTADO = 'APROBADA'", ['p' => $proceso]) > 0) {
            throw new ConflictHttpException('El proceso ya no se puede modificar: el abogado asesor firmó una actuación que lo menciona.');
        }
    }

    private function proceso(string $rad, int $id): E\Proceso
    {
        $p = $this->em->find(E\Proceso::class, $id);
        if (!$p || $p->caso->id !== $rad) throw $this->createNotFoundException('Proceso no encontrado.');
        return $p;
    }

    private function llenarProceso(E\Proceso $p, array $d): void
    {
        // Opcional. No siempre tiene 23 dígitos: se aceptan letras, números, guiones, puntos y barras (máx. 50)
        $radProc = strtoupper(preg_replace('/\s+/', '', (string) Entrada::texto($d, 'radicado', 60))) ?: null;
        if ($radProc !== null) {
            if (!preg_match('#^[A-Z0-9][A-Z0-9./-]{2,49}$#', $radProc)) {
                Entrada::error('El radicado del proceso solo admite letras, números, guiones, puntos o barras (entre 3 y 50 caracteres).');
            }
            $otro = $this->em->getRepository(E\Proceso::class)->findOneBy(['radicado' => $radProc]);
            if ($otro && $otro !== $p) throw new ConflictHttpException("El proceso $radProc ya está registrado.");
        }
        $p->radicado = $radProc;
        $p->despacho = $p->despachoOtro = null;
        $p->tipo = $this->sol->ref(E\TipoProceso::class, $d['tipo'] ?? null, true, 'Tipo de proceso');
        $p->tipoOtro = $p->tipo->id === 'OTR' ? Entrada::texto($d, 'tipoOtro', 100, true, '¿Cuál tipo de proceso?') : null;
        if (($d['despacho'] ?? '') === 'OTRO') {
            $p->despachoOtro = Entrada::texto($d, 'despachoOtro', 500, true, '¿Cuál despacho judicial?');
        } else {
            $p->despacho = $this->sol->ref(E\DespachoJudicial::class, $d['despacho'] ?? null, true, 'Despacho judicial');
        }
        $p->fechaInicio = Entrada::fecha($d, 'fechaInicio', true, 'Fecha de inicio');
    }

    #[Route('/casos/{rad}/procesos/{id<\d+>}', methods: ['DELETE'], requirements: ['rad' => 'ACCJD\d{12}'])]
    public function eliminarProceso(string $rad, int $id): JsonResponse
    {
        $this->exigirGestion($rad);
        $p = $this->proceso($rad, $id);
        $proc = $p->radicado ?? "sin radicado (#$id)";
        $usado = $this->db->fetchOne('SELECT COUNT(*) FROM (SELECT 1 FROM AUDIENCIA WHERE PROC_ID = :p UNION ALL SELECT 1 FROM ACTUACION_ADICIONAL_PROCESO WHERE PROC_ID = :p)', ['p' => $id]);
        if ($usado > 0) throw new ConflictHttpException('No se puede eliminar: el proceso tiene audiencias o actuaciones asociadas.');
        $u = $this->usuario();
        $this->em->wrapInTransaction(function () use ($u, $p, $proc, $id, $rad) {
            $tipo = $p->tipo->id === 'OTR' && $p->tipoOtro ? $p->tipoOtro : $p->tipo->nombre;
            $despacho = $p->despacho?->nombre ?? $p->despachoOtro;
            $this->eliminaciones->registrar($u, 'PROCESO', $id, "Eliminó el proceso judicial $proc ($tipo, $despacho).", $rad, null,
                ['radicado' => $p->radicado, 'tipo' => $tipo, 'despacho' => $despacho, 'fechaInicio' => $p->fechaInicio->format('Y-m-d')]);
            // Los archivos del proceso pasan a la papelera de anexos (respaldo)
            $this->eliminaciones->anexosAPapelera($u, 'PROC_ID', $id, "proceso $proc eliminado");
            $this->em->remove($p);
            $this->em->flush();
        });
        return $this->json(['mensaje' => 'Proceso eliminado. Queda registrado en el historial y sus archivos en la papelera de anexos.']);
    }

    // ---------------- Acciones de la dirección ----------------

    #[Route('/casos/{rad}/transferir', methods: ['POST'], requirements: ['rad' => 'ACCJD\d{12}'])]
    public function transferir(string $rad, Request $r): JsonResponse
    {
        $u = $this->exigir('CASOS', NivelPermiso::EDITAR);
        $coorId = $this->ctx->exigirCoordinador($u);
        $f = $this->casos->fila($rad);
        $this->casos->exigirEstado($f, Casos::ACTIVOS);
        $d = $this->datos($r);
        $destino = Entrada::entero($d, 'practicante') ?? Entrada::error('Selecciona el abogado practicante que recibe el caso.');
        $asesor = Entrada::entero($d, 'asesor') ?? (int) $f['ASES_ASIGNADO'];
        $tipo = Entrada::opcion($d, 'tipo', ['SUSTITUCION', 'REASIGNACION', 'OTRO'], true, 'Tipo de transferencia');
        $tipoOtro = $tipo === 'OTRO' ? Entrada::texto($d, 'tipoOtro', 100, true, '¿Cuál tipo de transferencia?') : null;
        $obs = Entrada::texto($d, 'observaciones', 1500, true, 'Observaciones de la transferencia');
        if ($asesor !== (int) $f['ASES_ASIGNADO']) $this->validarAsesorDeArea($asesor, $f['ARDE_ID']);
        if ($destino === (int) $f['PRAC_ASIGNADO']) Entrada::error('El caso ya está asignado a ese practicante.');
        if (!$this->db->fetchOne('SELECT 1 FROM PRACTICANTE WHERE PRAC_ID = :p AND PRAC_ACTIVO = 1', ['p' => $destino])) {
            throw new ConflictHttpException('El abogado practicante que recibe el caso no está activo.');
        }

        $acta = $this->em->wrapInTransaction(function () use ($rad, $f, $destino, $asesor, $coorId, $obs, $tipo, $tipoOtro) {
            $this->db->executeStatement('UPDATE ASIGNACION_CASO SET ASCA_ACTIVA = 0 WHERE CASO_RADICADO = :r', ['r' => $rad]);
            $s = new E\AsignacionCaso();
            $s->caso = $this->em->getReference(E\Caso::class, $rad);
            $s->practicante = $this->em->getReference(E\Practicante::class, $destino);
            $s->asesor = $this->em->getReference(E\Asesor::class, $asesor);
            $s->coordinador = $this->em->getReference(E\Coordinador::class, $coorId);
            $s->fecha = new \DateTimeImmutable();
            $s->activa = true;
            $s->motivo = 'TRANSFERENCIA';
            $this->em->persist($s);

            $t = new E\ActaTransferenciaCaso();
            $t->caso = $s->caso;
            $t->practicanteOrigen = $this->em->getReference(E\Practicante::class, (int) $f['PRAC_ASIGNADO']);
            $t->practicanteDestino = $s->practicante;
            $t->coordinador = $s->coordinador;
            $t->fecha = new \DateTimeImmutable();
            $t->tipo = $tipo;
            $t->tipoOtro = $tipoOtro;
            $t->observaciones = $obs;
            $this->em->persist($t);
            $this->em->flush();
            return $t;
        });
        $pdf = $this->documentos->pdf('transferencia', $this->expedientes->transferencia($acta->id));
        $this->db->executeStatement('UPDATE ACTA_TRANSFERENCIA_CASO SET ACTC_DOCUMENTO = :b WHERE ACTC_ID = :i',
            ['b' => $pdf, 'i' => $acta->id], ['b' => ParameterType::LARGE_OBJECT]);

        $this->notificador->notificar($this->notificador->codigoPracticante($destino), 'Recibiste un caso por transferencia',
            "La dirección te transfirió el caso $rad. Revisa el expediente y el acta de transferencia.", "/casos/$rad");
        $this->notificador->notificar($this->notificador->codigoPracticante((int) $f['PRAC_ASIGNADO']), 'Caso transferido',
            "El caso $rad fue transferido a otro abogado practicante.", null);
        $this->notificador->notificar($this->notificador->codigoAsesor($asesor), 'Cambio de practicante en un caso',
            "El caso $rad tiene un nuevo practicante asignado.", "/casos/$rad");
        return $this->json(['mensaje' => 'Caso transferido y acta generada.', 'acta' => $acta->id]);
    }

    #[Route('/transferencias/{id<\d+>}/documento', methods: ['GET'])]
    public function documentoTransferencia(int $id, Request $r): Response
    {
        $u = $this->exigir('CASOS');
        $rad = (string) $this->db->fetchOne('SELECT CASO_RADICADO FROM ACTA_TRANSFERENCIA_CASO WHERE ACTC_ID = :i', ['i' => $id]);
        if (!$rad) throw $this->createNotFoundException();
        $this->casos->exigirVer($u, $rad);
        return $this->documentos->respuesta('transferencia', $this->expedientes->transferencia($id), "Acta_transferencia_$rad", $r->query->get('formato', 'pdf'));
    }

    // ---------------- Cambio de área ----------------
    // El practicante solicita el cambio con la razón → la dirección lo aprueba y asigna un asesor de la nueva área (o lo rechaza).
    // La dirección también puede cambiar el área directamente.

    private function pendienteCambioArea(string $rad): ?int
    {
        $id = $this->db->fetchOne("SELECT CAAC_ID FROM CAMBIO_AREA_CASO WHERE CASO_RADICADO = :r AND CAAC_ESTADO = 'PENDIENTE'", ['r' => $rad]);
        return $id === false ? null : (int) $id;
    }

    private function validarAsesorDeArea(?int $asesor, string $area): int
    {
        $asesor ?? Entrada::error('Selecciona el abogado asesor de la nueva área.');
        if (!$this->db->fetchOne('SELECT 1 FROM AREA_DERECHO_ASESOR x JOIN ASESOR a ON a.ASES_ID = x.ASES_ID
                                   WHERE x.ASES_ID = :a AND x.ARDE_ID = :ar AND a.ASES_ACTIVO = 1', ['a' => $asesor, 'ar' => $area])) {
            Entrada::error('El abogado asesor seleccionado no pertenece a la nueva área o no está activo.');
        }
        return $asesor;
    }

    #[Route('/casos/{rad}/cambio-area/solicitud', methods: ['POST'], requirements: ['rad' => 'ACCJD\d{12}'])]
    public function solicitarCambioArea(string $rad, Request $r): JsonResponse
    {
        $u = $this->exigir('CASOS', NivelPermiso::AGREGAR);
        $f = $this->casos->exigirPracticanteAsignado($u, $rad);
        $this->casos->exigirEstado($f, [Casos::EN_TRAMITE]);
        if ($this->pendienteCambioArea($rad)) throw new ConflictHttpException('Ya hay una solicitud de cambio de área pendiente para este caso.');
        $d = $this->datos($r);
        $area = $this->sol->ref(E\AreaDerecho::class, $d['area'] ?? null, true, 'Nueva área');
        if ($area->id === $f['ARDE_ID']) Entrada::error('El caso ya pertenece a esa área.');

        $c = new E\CambioAreaCaso();
        $c->caso = $this->em->getReference(E\Caso::class, $rad);
        $c->areaOrigen = $this->em->getReference(E\AreaDerecho::class, $f['ARDE_ID']);
        $c->areaDestino = $area;
        $c->practicante = $this->em->getReference(E\Practicante::class, (int) $f['PRAC_ASIGNADO']);
        $c->fecha = new \DateTimeImmutable();
        $c->motivo = Entrada::texto($d, 'motivo', 1500, true, 'Razón del cambio de área');
        $c->estado = 'PENDIENTE';
        $this->em->persist($c);
        $this->em->flush();

        $this->notificador->notificar($this->notificador->coordinadores(), 'Solicitud de cambio de área',
            "El abogado practicante solicita pasar el caso $rad al área {$area->nombre}. Razón: {$c->motivo}", "/casos/$rad");
        $this->notificador->notificar($this->notificador->codigoAsesor((int) $f['ASES_ASIGNADO']), 'Solicitud de cambio de área',
            "El abogado practicante solicitó pasar el caso $rad al área {$area->nombre}. La dirección decidirá.", "/casos/$rad", false);
        return $this->json(['mensaje' => 'Solicitud enviada a la dirección. Te avisaremos cuando la responda.'], 201);
    }

    #[Route('/cambios-area/{id<\d+>}/respuesta', methods: ['POST'])]
    public function responderCambioArea(int $id, Request $r): JsonResponse
    {
        $u = $this->exigir('CASOS', NivelPermiso::EDITAR);
        $coorId = $this->ctx->exigirCoordinador($u);
        $c = $this->em->find(E\CambioAreaCaso::class, $id) ?? throw $this->createNotFoundException('Solicitud no encontrada.');
        if ($c->estado !== 'PENDIENTE') throw new ConflictHttpException('La solicitud ya fue respondida.');
        $rad = $c->caso->id;
        $f = $this->casos->fila($rad);
        $d = $this->datos($r);
        $aprobar = (bool) ($d['aprobar'] ?? false);

        if (!$aprobar) {
            $c->estado = 'RECHAZADO';
            $c->observaciones = Entrada::texto($d, 'observaciones', 1500, true, 'Razón del rechazo');
            $c->coordinador = $this->em->getReference(E\Coordinador::class, $coorId);
            $c->fechaRespuesta = new \DateTimeImmutable();
            $this->em->flush();
            $this->notificador->notificar($this->notificador->codigoPracticante($c->practicante?->id), 'Cambio de área no aprobado',
                "La dirección no aprobó pasar el caso $rad al área {$c->areaDestino->nombre}: {$c->observaciones}", "/casos/$rad");
            return $this->json(['mensaje' => 'Solicitud rechazada.']);
        }

        $this->casos->exigirEstado($f, [Casos::EN_TRAMITE]);
        $asesor = $this->validarAsesorDeArea(Entrada::entero($d, 'asesor'), $c->areaDestino->id);
        $c->observaciones = Entrada::texto($d, 'observaciones', 1500);
        $this->aplicarCambioArea($c, $f, $asesor, $coorId);
        return $this->json(['mensaje' => "Cambio aprobado: el caso pasó al área {$c->areaDestino->nombre}."]);
    }

    /** Cambio directo hecho por la dirección (sin solicitud del practicante) */
    #[Route('/casos/{rad}/cambiar-area', methods: ['POST'], requirements: ['rad' => 'ACCJD\d{12}'])]
    public function cambiarArea(string $rad, Request $r): JsonResponse
    {
        $u = $this->exigir('CASOS', NivelPermiso::EDITAR);
        $coorId = $this->ctx->exigirCoordinador($u);
        $f = $this->casos->fila($rad);
        $this->casos->exigirEstado($f, [Casos::EN_TRAMITE]);
        if ($this->pendienteCambioArea($rad)) throw new ConflictHttpException('Hay una solicitud de cambio de área pendiente: respóndela primero.');
        $d = $this->datos($r);
        $area = $this->sol->ref(E\AreaDerecho::class, $d['area'] ?? null, true, 'Nueva área');
        if ($area->id === $f['ARDE_ID']) Entrada::error('El caso ya pertenece a esa área.');
        $asesor = $this->validarAsesorDeArea(Entrada::entero($d, 'asesor'), $area->id);

        $c = new E\CambioAreaCaso();
        $c->caso = $this->em->getReference(E\Caso::class, $rad);
        $c->areaOrigen = $this->em->getReference(E\AreaDerecho::class, $f['ARDE_ID']);
        $c->areaDestino = $area;
        $c->fecha = new \DateTimeImmutable();
        $c->motivo = Entrada::texto($d, 'motivo', 1500, true, 'Razón del cambio');
        $this->em->persist($c);
        $this->aplicarCambioArea($c, $f, $asesor, $coorId);
        return $this->json(['mensaje' => "Caso trasladado al área {$area->nombre}."]);
    }

    /** Aprueba el cambio: nueva asignación (mismo practicante, asesor de la nueva área) y actualiza el área del caso */
    private function aplicarCambioArea(E\CambioAreaCaso $c, array $f, int $asesor, int $coorId): void
    {
        $rad = $c->caso->id;
        $this->em->wrapInTransaction(function () use ($c, $f, $asesor, $coorId, $rad) {
            $c->estado = 'APROBADO';
            $c->coordinador = $this->em->getReference(E\Coordinador::class, $coorId);
            $c->asesor = $this->em->getReference(E\Asesor::class, $asesor);
            $c->fechaRespuesta = new \DateTimeImmutable();

            $this->db->executeStatement('UPDATE ASIGNACION_CASO SET ASCA_ACTIVA = 0 WHERE CASO_RADICADO = :r', ['r' => $rad]);
            $s = new E\AsignacionCaso();
            $s->caso = $c->caso;
            $s->practicante = $this->em->getReference(E\Practicante::class, (int) $f['PRAC_ASIGNADO']);
            $s->asesor = $c->asesor;
            $s->coordinador = $c->coordinador;
            $s->fecha = new \DateTimeImmutable();
            $s->activa = true;
            $s->motivo = 'CAMBIO_AREA';
            $this->em->persist($s);
            $this->em->flush();
            $this->db->executeStatement('UPDATE CASO SET ARDE_ID = :a WHERE CASO_RADICADO = :r', ['a' => $c->areaDestino->id, 'r' => $rad]);
        });

        $msg = "El caso $rad pasó al área {$c->areaDestino->nombre}.";
        $this->notificador->notificar($this->notificador->codigoPracticante((int) $f['PRAC_ASIGNADO']), 'Cambio de área aprobado', $msg . ($c->observaciones ? " {$c->observaciones}" : ''), "/casos/$rad");
        $this->notificador->notificar($this->notificador->codigoAsesor($asesor), 'Nuevo caso para acompañar', "$msg Fuiste designado(a) como abogado(a) asesor(a).", "/casos/$rad");
        if ((int) $f['ASES_ASIGNADO'] !== $asesor) {
            $this->notificador->notificar($this->notificador->codigoAsesor((int) $f['ASES_ASIGNADO']), 'Cambio de área del caso', "$msg Ya no estás a cargo de su asesoría.", null);
        }
    }

    /** Expediente completo en PDF: portada, acta de derechos y entrevista, control de actuaciones, cierre y los anexos (documentos e imágenes) */
    #[Route('/casos/{rad}/expediente', methods: ['GET'], requirements: ['rad' => 'ACCJD\d{12}'])]
    public function expediente(string $rad): Response
    {
        $u = $this->exigir('CASOS');
        $this->casos->exigirVer($u, $rad);
        $detalle = $this->casos->detalle($rad, $u);
        $cierre = $this->db->fetchOne("SELECT MAX(CICA_ID) FROM CIERRE_CASO WHERE CASO_RADICADO = :r AND CICA_ESTADO = 'APROBADO'", ['r' => $rad]);
        $datos = [
            'radicado' => $rad,
            'detalle' => $detalle,
            'entrevistaDatos' => $this->expedientes->entrevista($rad),
            'actuacionesDatos' => $this->expedientes->actuaciones($rad),
            'cierreDatos' => $cierre ? $this->expedientes->cierre((int) $cierre) : null,
        ];
        return Documentos::archivo($this->expedienteCompleto->generar($datos), "Expediente_$rad.pdf", 'application/pdf', true);
    }

    #[Route('/casos/{rad}/actuaciones/documento', methods: ['GET'], requirements: ['rad' => 'ACCJD\d{12}'])]
    public function documentoActuaciones(string $rad, Request $r): Response
    {
        $u = $this->exigir('CASOS');
        $this->casos->exigirVer($u, $rad);
        return $this->documentos->respuesta('actuaciones', $this->expedientes->actuaciones($rad), "Control_actuaciones_$rad", $r->query->get('formato', 'pdf'));
    }
}
