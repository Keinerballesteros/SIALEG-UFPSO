<?php
namespace App\Controller\Api;

use App\Entity as E;
use App\Service\Casos;
use App\Service\Contexto;
use App\Service\Contrapartes;
use App\Service\Documentos;
use App\Service\Entrada;
use App\Service\Expedientes;
use App\Service\Firmas;
use App\Service\NivelPermiso;
use App\Service\Notificador;
use App\Service\Radicados;
use App\Service\Solicitantes;
use App\Service\Sql;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Entrevista al usuario (acta de reparto) y su aprobación:
 * practicante entrevista y firma con el usuario → el director(a) la revisa, la firma y asigna practicante y asesor (o lo deja a la
 * coordinación) → el asesor designado la revisa y la firma → caso en trámite.
 * Quien entrevistó puede corregirla hasta que el asesor dé su visto bueno.
 */
#[Route('/api/entrevistas')]
class EntrevistaController extends ApiBase
{
    /** Texto provisional para columnas obligatorias mientras la entrevista está en borrador */
    public const PENDIENTE = 'Pendiente por diligenciar';

    private const VBG = ['hechos' => 2000, 'fechaHecho' => 100, 'primeraVez' => 500, 'frecuencia' => 500, 'contactoAgresor' => 500,
        'identidadAgresor' => 1000, 'relacionAgresor' => 500, 'viveConAgresor' => 500, 'antecedentes' => 1000, 'denuncia' => 1000,
        'acompanamiento' => 500, 'atencionMedica' => 500, 'redApoyo' => 500];

    public function __construct(
        private Connection $db,
        private EntityManagerInterface $em,
        private Solicitantes $solicitantes,
        private Contrapartes $contrapartes,
        private Contexto $ctx,
        private Casos $casos,
        private Radicados $radicados,
        private Firmas $firmas,
        private Notificador $notificador,
        private Documentos $documentos,
        private Expedientes $expedientes,
    ) {}

    #[Route('', methods: ['GET'])]
    public function listar(Request $r): JsonResponse
    {
        $u = $this->exigir('ENTREVISTAS');
        $where = [];
        $p = [];
        if ($u->acceso === 'PRA') {
            $where[] = 'a.PRAC_ID = :p';
            $p['p'] = $this->ctx->exigirPracticante($u);
        } elseif ($u->acceso === 'ASE') {
            // El asesor ve las entrevistas de los casos que la dirección le asignó
            $where[] = "EXISTS (SELECT 1 FROM ASIGNACION_CASO z WHERE z.CASO_RADICADO = c.CASO_RADICADO AND z.ASCA_ACTIVA = 1 AND z.ASES_ID = :p)";
            $p['p'] = $this->ctx->exigirAsesor($u);
            $where[] = "c.CASO_ESTADO <> 'BORRADOR'";
        } else {
            $where[] = "c.CASO_ESTADO <> 'BORRADOR'";
        }
        if ($estado = $r->query->get('estado')) {
            if ($estado === 'APROBADAS') {   // ya con el visto bueno del abogado asesor, sin importar cómo vaya el caso
                $where[] = "c.CASO_ESTADO IN ('EN_TRAMITE', 'SUSPENDIDO', 'SOLICITUD_CIERRE', 'CERRADO')";
            } else {
                $where[] = 'c.CASO_ESTADO = :e';
                $p['e'] = $estado;
            }
        }
        if ($q = trim((string) $r->query->get('q', ''))) {
            $where[] = '(UPPER(' . Sql::nombre('s', 'SOLI') . ') LIKE :q OR s.SOLI_NRODI LIKE :q OR c.CASO_RADICADO LIKE :q)';
            $p['q'] = '%' . mb_strtoupper($q) . '%';
        }
        $filas = $this->db->fetchAllAssociative(
            'SELECT c.CASO_RADICADO AS "radicado", a.ACRE_FECHAREGI AS "fecha", c.CASO_ESTADO AS "estado", ar.ARDE_NOMBRE AS "area",
                    ' . Sql::nombre('s', 'SOLI') . ' AS "solicitante", s.SOLI_NRODI AS "documento", ' . Sql::nombre('pe', 'UECP') . ' AS "practicante",
                    a.ACRE_ESVBG AS "esVbg", (SELECT z.PRAC_ID FROM ASIGNACION_CASO z WHERE z.CASO_RADICADO = c.CASO_RADICADO AND z.ASCA_ACTIVA = 1) AS "asignado"
               FROM ACTA_REPARTO_ENTREVISTA a JOIN CASO c ON c.ACRE_RADICADO = a.ACRE_RADICADO
               JOIN SOLICITANTE s ON s.SOLI_ID = a.SOLI_ID JOIN AREA_DERECHO ar ON ar.ARDE_ID = a.ARDE_ID
               ' . Sql::joinPracticante('a.PRAC_ID', 'pe') . '
              WHERE ' . implode(' AND ', $where) . ' ORDER BY a.ACRE_FECHAREGI DESC FETCH FIRST 300 ROWS ONLY', $p);
        $yo = $u->acceso === 'PRA' ? $p['p'] : null;
        return $this->json(array_map(function ($f) use ($yo) {
            $solo = $yo !== null && (int) $f['asignado'] !== $yo;
            unset($f['asignado']);
            return $this->estadoVisible($f['estado'], $solo) + $f;
        }, $filas));
    }

    #[Route('/{rad}', methods: ['GET'], requirements: ['rad' => 'ACCJD\d{12}'])]
    public function ver(string $rad): JsonResponse
    {
        $u = $this->exigir('ENTREVISTAS');
        $f = $this->casos->exigirVerEntrevista($u, $rad);
        $rel = $this->casos->relacion($u, $f);
        $soloEntrevista = $rel === 'ENTREVISTADOR';
        $a = $this->em->find(E\ActaRepartoEntrevista::class, $rad);
        $c = $this->em->find(E\Caso::class, $rad);
        $vbg = $this->em->find(E\EntrevistaVbg::class, $rad);
        $estado = $c->estado;

        $datosVbg = [];
        foreach (array_keys(self::VBG) as $k) $datosVbg[$k] = $vbg?->$k;

        return $this->json([
            'radicado' => $rad,
            ...$this->estadoVisible($estado, $soloEntrevista),
            'fecha' => $a->fechaRegistro->format('Y-m-d H:i:s'),
            'practicante' => $this->casos->resumenEntrevista($rad)['practicante'],
            'relacion' => $rel,
            'asignacion' => $f['ASES_ASIGNADO'] && !$soloEntrevista ? $this->db->fetchAssociative(
                'SELECT ' . Sql::nombre('pe', 'UECP') . ' AS "practicante", ' . Sql::nombre('ae', 'UACP') . ' AS "asesor" FROM ASIGNACION_CASO x
                 ' . Sql::joinPracticante('x.PRAC_ID', 'pe') . ' ' . Sql::joinAdministrativo('ASESOR', 'ASES_ID', 'x.ASES_ID', 'ae') . '
                 WHERE x.CASO_RADICADO = :r AND x.ASCA_ACTIVA = 1', ['r' => $rad]) : null,
            'solicitante' => $this->solicitantes->leer($a->solicitante->id),
            'entrevista' => [
                'area' => $a->area->id, 'esVbg' => $a->esVbg === 'SI', 'vbg' => $datosVbg, 'orientacion' => $a->orientacion,
                'hechos' => $c->hechos, 'pretensiones' => $c->pretensiones === self::PENDIENTE ? '' : $c->pretensiones,
                'cuantia' => $c->cuantia, 'problemaJuridico' => $c->problemaJuridico,
                'concepto' => $c->conceptoPracticante === self::PENDIENTE ? '' : $c->conceptoPracticante,
                'requisitoProcedibilidad' => $c->requisitoProcedibilidad, 'conciliable' => $c->conciliable,
                'procedenteAtencion' => $c->procedenteAtencion, 'pruebas' => $a->pruebas,
                'autorizaciones' => ['datos' => $a->autDatos, 'universidad' => $a->autUniversidad,
                    'comunicacion' => $a->autComunicacion, 'infoCaso' => $a->autInfoCaso],
            ],
            'contrapartes' => $this->contrapartes->paraFormulario($rad),
            'firmaSolicitante' => Firmas::aDataUri($a->firmaSolicitante),
            'firmaPracticante' => Firmas::aDataUri($a->firmaPracticante),
            'revisiones' => $this->casos->resumenEntrevista($rad)['revisiones'],
            'anexos' => $this->db->fetchAllAssociative(
                'SELECT ANEX_ID AS "id", ANEX_TIPO AS "tipo", ANEX_DESCRIPCION AS "descripcion", ANEX_NOMBREARCHIVO AS "nombre", ANEX_MIME AS "mime", ANEX_TAMANO AS "tamano"
                   FROM ANEXO WHERE CASO_RADICADO = :r AND ANEX_ELIMINADO = 0 AND (:todos = 1 OR ANEX_SUBIDOPOR = :yo) ORDER BY ANEX_ID',
                ['r' => $rad, 'todos' => $soloEntrevista ? 0 : 1, 'yo' => $u->codigoUni]),
            'acciones' => [
                'editar' => $u->acceso === 'PRA' && (int) $f['ENTREVISTADOR'] === $this->ctx->practicanteId($u)
                    && in_array($estado, Casos::EN_ENTREVISTA, true),
                'revisarAsesor' => $rel === 'ASESOR' && $estado === Casos::REVISION_ASESOR,
                'aprobarDirector' => $u->esDirector() && $estado === Casos::REVISION_DIRECTOR,
                'asignar' => $u->esDireccion() && $estado === Casos::POR_ASIGNAR,
                'verCaso' => !$soloEntrevista && !in_array($estado, Casos::EN_ENTREVISTA, true) && $this->puede('CASOS'),
                'areaFija' => $f['ASES_ASIGNADO'] !== null,
            ],
        ]);
    }

    /** A quien solo hizo la entrevista no se le informa cómo va el caso: únicamente que su entrevista fue aprobada */
    private function estadoVisible(string $estado, bool $soloEntrevista): array
    {
        if ($soloEntrevista && !in_array($estado, Casos::EN_ENTREVISTA, true)) return ['estado' => 'APROBADA', 'estadoTexto' => 'Entrevista aprobada'];
        return ['estado' => $estado, 'estadoTexto' => Casos::ETIQUETAS[$estado] ?? $estado];
    }

    #[Route('', methods: ['POST'])]
    public function crear(Request $r): JsonResponse
    {
        $u = $this->exigir('ENTREVISTAS', NivelPermiso::AGREGAR);
        $pracId = $this->ctx->exigirPracticante($u);
        $d = $this->datos($r);

        for ($intento = 0; ; $intento++) {
            try {
                $rad = $this->em->wrapInTransaction(function () use ($d, $pracId) {
                    $ahora = new \DateTimeImmutable();
                    $a = new E\ActaRepartoEntrevista();
                    $a->id = $this->radicados->siguiente($ahora);
                    $a->fechaRegistro = $ahora;
                    $a->practicante = $this->em->getReference(E\Practicante::class, $pracId);
                    $c = new E\Caso();
                    $c->id = $a->id;
                    $c->acta = $a;
                    $c->fechaRegistro = $ahora;
                    $c->estado = Casos::BORRADOR;
                    $this->llenar($a, $c, $d);
                    return $a->id;
                });
                break;
            } catch (UniqueConstraintViolationException $e) {
                // Dos entrevistas registradas al mismo tiempo: se recalcula el consecutivo
                $this->em->clear();
                if ($intento >= 2) throw $e;
            }
        }
        $this->despuesDeGuardar($rad, (bool) ($d['enviar'] ?? false));
        return $this->json(['radicado' => $rad, 'mensaje' => "Entrevista registrada con radicado $rad."], 201);
    }

    #[Route('/{rad}', methods: ['PUT'], requirements: ['rad' => 'ACCJD\d{12}'])]
    public function editar(string $rad, Request $r): JsonResponse
    {
        $u = $this->exigir('ENTREVISTAS', NivelPermiso::AGREGAR);
        $pracId = $this->ctx->exigirPracticante($u);
        $f = $this->casos->fila($rad);
        if ((int) $f['ENTREVISTADOR'] !== $pracId) throw new AccessDeniedHttpException('Solo quien realizó la entrevista puede editarla.');
        $this->casos->exigirEstado($f, Casos::EN_ENTREVISTA);
        $d = $this->datos($r);
        // Si ya está en revisión sigue completa: se valida como enviada y no cambia de etapa
        $enRevision = !in_array($f['CASO_ESTADO'], [Casos::BORRADOR, Casos::DEVUELTO], true);
        if ($enRevision) $d['enviar'] = true;
        if ($f['ASES_ASIGNADO'] !== null && ($d['entrevista']['area'] ?? null) !== $f['ARDE_ID']) {
            Entrada::error('El caso ya tiene un abogado asesor del área: el área se cambia con «Solicitar cambio de área» cuando el caso esté en trámite.');
        }
        $this->em->wrapInTransaction(function () use ($rad, $d) {
            $this->llenar($this->em->find(E\ActaRepartoEntrevista::class, $rad), $this->em->find(E\Caso::class, $rad), $d);
        });
        if ($enRevision) {
            $dest = match ($f['CASO_ESTADO']) {
                Casos::REVISION_ASESOR => [$this->notificador->codigoAsesor((int) $f['ASES_ASIGNADO'])],
                default => $this->notificador->directores(),
            };
            $this->notificador->notificar($dest, 'Entrevista modificada', "El abogado practicante modificó la entrevista $rad mientras está en revisión.", "/entrevistas/$rad", false);
            return $this->json(['radicado' => $rad, 'mensaje' => 'Cambios guardados. La entrevista sigue en revisión.']);
        }
        $this->despuesDeGuardar($rad, (bool) ($d['enviar'] ?? false));
        return $this->json(['radicado' => $rad, 'mensaje' => 'Entrevista actualizada.']);
    }

    private function llenar(E\ActaRepartoEntrevista $a, E\Caso $c, array $d): void
    {
        $e = $d['entrevista'] ?? [];
        $enviar = (bool) ($d['enviar'] ?? false);

        $a->solicitante = $this->solicitantes->guardar($d['solicitante'] ?? [], $enviar);
        $a->area = $this->solicitantes->ref(E\AreaDerecho::class, $e['area'] ?? null, true, 'Área del derecho');
        $c->area = $a->area;
        $a->esVbg = !empty($e['esVbg']) ? 'SI' : 'NO';
        $a->orientacion = Entrada::texto($e, 'orientacion', 2000);
        $a->pruebas = Entrada::texto($e, 'pruebas', 2000);
        $aut = $e['autorizaciones'] ?? [];
        $a->autDatos = Entrada::siNo($aut, 'datos', $enviar, 'Autorización de tratamiento de datos');
        $a->autUniversidad = Entrada::siNo($aut, 'universidad', $enviar, 'Autorización a la Universidad');
        $a->autComunicacion = Entrada::siNo($aut, 'comunicacion', $enviar, 'Autorización de comunicaciones');
        $a->autInfoCaso = Entrada::siNo($aut, 'infoCaso', $enviar, 'Autorización de información del caso');

        // Firmas: si llegan nuevas se reemplazan; para enviar a revisión ambas son obligatorias
        if (array_key_exists('firmaSolicitante', $d)) $a->firmaSolicitante = $this->firmas->decodificar($d['firmaSolicitante'], false);
        if (array_key_exists('firmaPracticante', $d)) $a->firmaPracticante = $this->firmas->decodificar($d['firmaPracticante'], false);
        if ($enviar && (!$a->firmaSolicitante || !$a->firmaPracticante)) {
            Entrada::error('Para enviar la entrevista a revisión deben firmar el usuario(a) y el abogado practicante.');
        }

        $c->hechos = Entrada::texto($e, 'hechos', 4000, $enviar, 'Hechos');
        // Las pretensiones y el concepto son obligatorios en la BD; en borrador se guardan con un texto provisional
        $c->pretensiones = Entrada::texto($e, 'pretensiones', 4000, $enviar, 'Pretensiones') ?? self::PENDIENTE;
        $c->cuantia = Entrada::numero($e, 'cuantia', 'Cuantía');
        $c->problemaJuridico = Entrada::texto($e, 'problemaJuridico', 4000, $enviar, 'Problema jurídico');
        $c->conceptoPracticante = Entrada::texto($e, 'concepto', 4000, $enviar, 'Concepto del abogado practicante') ?? self::PENDIENTE;
        $c->requisitoProcedibilidad = Entrada::siNo($e, 'requisitoProcedibilidad', $enviar, '¿La ley exige requisito de procedibilidad?');
        $c->conciliable = Entrada::siNo($e, 'conciliable', $enviar, '¿Es posible conciliar el caso?');
        $c->procedenteAtencion = Entrada::siNo($e, 'procedenteAtencion') ?? 'SI';

        $this->em->persist($a);
        $this->em->persist($c);
        $this->em->flush();

        // Entrevista para casos de violencia de género (sección II)
        $vbg = $this->em->find(E\EntrevistaVbg::class, $a->id);
        if ($a->esVbg === 'SI') {
            if (!$vbg) {
                $vbg = new E\EntrevistaVbg();
                $vbg->acta = $a;
            }
            foreach (self::VBG as $k => $max) $vbg->$k = Entrada::texto($e['vbg'] ?? [], $k, $max);
            $this->em->persist($vbg);
        } elseif ($vbg) {
            $this->em->remove($vbg);
        }
        $this->contrapartes->sincronizar($c, (array) ($d['contrapartes'] ?? []));
        $this->em->flush();
    }

    private function despuesDeGuardar(string $rad, bool $enviar): void
    {
        if (!$enviar) return;
        $this->em->clear();
        $c = $this->em->find(E\Caso::class, $rad);
        // Primero la dirección; si ya estaba asignada (la devolvió el asesor) vuelve directamente al asesor
        $asesor = (int) ($this->casos->fila($rad)['ASES_ASIGNADO'] ?? 0);
        $c->estado = $asesor ? Casos::REVISION_ASESOR : Casos::REVISION_DIRECTOR;
        $c->acta->fechaEnvio = new \DateTimeImmutable();
        $this->em->flush();
        $this->notificador->notificar(
            $asesor ? [$this->notificador->codigoAsesor($asesor)] : $this->notificador->directores(),
            $asesor ? 'Entrevista corregida: necesita tu revisión' : 'Entrevista pendiente de revisión',
            "La entrevista $rad del área {$c->acta->area->nombre} necesita tu revisión y firma.",
            "/entrevistas/$rad"
        );
    }

    #[Route('/{rad}/revision-asesor', methods: ['POST'], requirements: ['rad' => 'ACCJD\d{12}'])]
    public function revisionAsesor(string $rad, Request $r): JsonResponse
    {
        $u = $this->exigir('ENTREVISTAS', NivelPermiso::EDITAR);
        $asesId = $this->ctx->exigirAsesor($u);
        $f = $this->casos->fila($rad);
        if ((int) $f['ASES_ASIGNADO'] !== $asesId) {
            throw new AccessDeniedHttpException('Solo el abogado asesor designado por la dirección puede revisar la entrevista.');
        }
        $this->casos->exigirEstado($f, [Casos::REVISION_ASESOR]);
        $d = $this->datos($r);
        $vobo = Entrada::opcion($d, 'vobo', ['SI', 'NO'], true, 'Visto bueno');
        $obs = Entrada::texto($d, 'observaciones', 1500, $vobo === 'NO', 'Observaciones');

        $x = new E\AprobacionAsesorActa();
        $x->asesor = $this->em->getReference(E\Asesor::class, $asesId);
        $x->actaRepartoEntrevista = $this->em->getReference(E\ActaRepartoEntrevista::class, $rad);
        $x->vobo = $vobo;
        $x->observaciones = $obs;
        $x->fecha = new \DateTimeImmutable();
        $x->firma = $this->firmas->decodificar($d['firma'] ?? null, $vobo === 'SI', 'del abogado asesor');
        $this->em->persist($x);
        $this->em->flush();

        $estudiante = $this->notificador->codigoPracticante((int) $f['ENTREVISTADOR']);
        if ($vobo === 'SI') {
            $this->casos->cambiarEstado($rad, Casos::EN_TRAMITE);
            // Copia definitiva del acta firmada por todos
            $pdf = $this->documentos->pdf('entrevista', $this->expedientes->entrevista($rad));
            $this->db->executeStatement('UPDATE ACTA_REPARTO_ENTREVISTA SET ACRE_ARCHIVO = :b WHERE ACRE_RADICADO = :r',
                ['b' => $pdf, 'r' => $rad], ['b' => \Doctrine\DBAL\ParameterType::LARGE_OBJECT]);
            $asignado = $this->notificador->codigoPracticante((int) $f['PRAC_ASIGNADO']);
            $this->notificador->notificar($asignado, 'Ya puedes gestionar el caso',
                "El abogado asesor aprobó la entrevista: el caso $rad está en trámite a tu cargo. Registra tus actuaciones.", "/casos/$rad");
            if ($estudiante !== $asignado) {
                $this->notificador->notificar($estudiante, 'El abogado asesor aprobó tu entrevista', "La entrevista $rad fue aprobada y firmada por el abogado asesor.", "/entrevistas/$rad");
            }
            $this->notificador->notificar($this->notificador->directores(), 'Entrevista aprobada por el abogado asesor', "El caso $rad quedó en trámite.", "/casos/$rad", false);
        } else {
            $this->casos->cambiarEstado($rad, Casos::DEVUELTO);
            $this->notificador->notificar($estudiante, 'Entrevista devuelta con observaciones',
                "El abogado asesor devolvió la entrevista $rad: $obs", "/entrevistas/$rad");
        }
        return $this->json(['mensaje' => $vobo === 'SI' ? 'Entrevista aprobada y firmada. El caso quedó en trámite.' : 'Entrevista devuelta al abogado practicante.']);
    }

    #[Route('/{rad}/revision-director', methods: ['POST'], requirements: ['rad' => 'ACCJD\d{12}'])]
    public function revisionDirector(string $rad, Request $r): JsonResponse
    {
        $u = $this->exigir('ENTREVISTAS', NivelPermiso::EDITAR);
        if (!$u->esDirector()) throw new AccessDeniedHttpException('Solo el director(a) aprueba y firma las entrevistas.');
        $coorId = $this->ctx->exigirCoordinador($u);
        $f = $this->casos->fila($rad);
        $this->casos->exigirEstado($f, [Casos::REVISION_DIRECTOR]);
        $d = $this->datos($r);
        $vobo = Entrada::opcion($d, 'vobo', ['SI', 'NO'], true, 'Visto bueno');
        $obs = Entrada::texto($d, 'observaciones', 1500, $vobo === 'NO', 'Observaciones');

        // La asignación se hace aquí mismo o se deja para la coordinación
        $asignar = $vobo === 'SI' && (bool) ($d['asignarAhora'] ?? true);
        [$pracId, $asesId] = $asignar ? $this->leerAsignables($d, $f['ARDE_ID']) : [null, null];

        $this->em->wrapInTransaction(function () use ($rad, $coorId, $vobo, $obs, $d, $asignar, $pracId, $asesId) {
            $x = new E\AprobacionCoordinadorActa();
            $x->coordinador = $this->em->getReference(E\Coordinador::class, $coorId);
            $x->actaRepartoEntrevista = $this->em->getReference(E\ActaRepartoEntrevista::class, $rad);
            $x->vobo = $vobo;
            $x->observaciones = $obs;
            $x->fecha = new \DateTimeImmutable();
            $x->firma = $this->firmas->decodificar($d['firma'] ?? null, $vobo === 'SI', 'de la dirección');
            $this->em->persist($x);

            if ($asignar) $this->crearAsignacion($rad, $pracId, $asesId, $coorId);
            $this->em->flush();
            $this->casos->cambiarEstado($rad, $vobo === 'NO' ? Casos::DEVUELTO : ($asignar ? Casos::REVISION_ASESOR : Casos::POR_ASIGNAR));
        });

        $entrevistador = $this->notificador->codigoPracticante((int) $f['ENTREVISTADOR']);
        if ($vobo === 'SI') {
            $this->notificador->notificar($entrevistador, 'La dirección aprobó tu entrevista',
                "La dirección revisó y firmó la entrevista $rad." . ($asignar ? ' Ahora la revisa el abogado asesor.' : ' Falta asignar el abogado practicante y el abogado asesor.'), "/entrevistas/$rad");
            if ($asignar) {
                $this->avisarAsignacion($rad, $pracId, $asesId);
            } else {
                $this->notificador->notificar(array_diff($this->notificador->coordinadores(), [$u->codigoUni]), 'Caso pendiente de asignación',
                    "La dirección aprobó la entrevista $rad: asigna el abogado practicante y el abogado asesor.", "/entrevistas/$rad");
            }
        } else {
            $this->notificador->notificar($entrevistador, 'Entrevista devuelta por la dirección',
                "La dirección devolvió la entrevista $rad: $obs", "/entrevistas/$rad");
        }
        return $this->json(['mensaje' => match (true) {
            $vobo === 'NO' => 'Entrevista devuelta al abogado practicante.',
            $asignar => 'Entrevista aprobada y asignada. El abogado asesor ya puede revisarla.',
            default => 'Entrevista aprobada. Quedó pendiente de asignación.',
        }]);
    }

    /** Asigna practicante y asesor a una entrevista que la dirección ya aprobó (dirección o coordinación) */
    #[Route('/{rad}/asignar', methods: ['POST'], requirements: ['rad' => 'ACCJD\d{12}'])]
    public function asignar(string $rad, Request $r): JsonResponse
    {
        $u = $this->exigir('ENTREVISTAS', NivelPermiso::EDITAR);
        $coorId = $this->ctx->exigirCoordinador($u);
        $f = $this->casos->fila($rad);
        $this->casos->exigirEstado($f, [Casos::POR_ASIGNAR]);
        [$pracId, $asesId] = $this->leerAsignables($this->datos($r), $f['ARDE_ID']);
        $this->em->wrapInTransaction(function () use ($rad, $pracId, $asesId, $coorId) {
            $this->crearAsignacion($rad, $pracId, $asesId, $coorId);
            $this->em->flush();
            $this->casos->cambiarEstado($rad, Casos::REVISION_ASESOR);
        });
        $this->avisarAsignacion($rad, $pracId, $asesId);
        return $this->json(['mensaje' => 'Caso asignado. El abogado asesor ya puede revisar la entrevista.']);
    }

    private function crearAsignacion(string $rad, int $pracId, int $asesId, int $coorId): void
    {
        $s = new E\AsignacionCaso();
        $s->caso = $this->em->getReference(E\Caso::class, $rad);
        $s->practicante = $this->em->getReference(E\Practicante::class, $pracId);
        $s->asesor = $this->em->getReference(E\Asesor::class, $asesId);
        $s->coordinador = $this->em->getReference(E\Coordinador::class, $coorId);
        $s->fecha = new \DateTimeImmutable();
        $s->activa = true;
        $s->motivo = 'ASIGNACION';
        $this->em->persist($s);
    }

    private function avisarAsignacion(string $rad, int $pracId, int $asesId): void
    {
        $this->notificador->notificar($this->notificador->codigoAsesor($asesId), 'Entrevista para revisar y firmar',
            "Fuiste designado(a) como abogado(a) asesor(a) del caso $rad. Revisa y firma la entrevista.", "/entrevistas/$rad");
        $this->notificador->notificar($this->notificador->codigoPracticante($pracId), 'Se te asignó un nuevo caso',
            "Se te asignó el caso $rad. Podrás gestionarlo cuando el abogado asesor apruebe la entrevista.", "/entrevistas/$rad");
    }

    /** @return array{int, int} practicante y asesor validados */
    private function leerAsignables(array $d, string $area): array
    {
        $pracId = Entrada::entero($d, 'practicante') ?? Entrada::error('Selecciona el abogado practicante que llevará el caso.');
        $asesId = Entrada::entero($d, 'asesor') ?? Entrada::error('Selecciona el abogado asesor que acompañará el caso.');
        $this->validarAsignables($pracId, $asesId);
        if (!in_array($area, $this->ctx->areasAsesor($asesId), true)) Entrada::error('El abogado asesor seleccionado no es del área del caso.');
        return [$pracId, $asesId];
    }

    private function validarAsignables(int $pracId, int $asesId): void
    {
        if (!$this->db->fetchOne('SELECT 1 FROM PRACTICANTE WHERE PRAC_ID = :p AND PRAC_ACTIVO = 1', ['p' => $pracId])) {
            throw new ConflictHttpException('El abogado practicante seleccionado no está activo.');
        }
        if (!$this->db->fetchOne('SELECT 1 FROM ASESOR WHERE ASES_ID = :a AND ASES_ACTIVO = 1', ['a' => $asesId])) {
            throw new ConflictHttpException('El abogado asesor seleccionado no está activo.');
        }
    }

    #[Route('/{rad}/documento', methods: ['GET'], requirements: ['rad' => 'ACCJD\d{12}'])]
    public function documento(string $rad, Request $r): Response
    {
        $u = $this->usuario();
        if (!$this->puede('ENTREVISTAS') && !$this->puede('CASOS')) throw new AccessDeniedHttpException();
        $this->casos->exigirVerEntrevista($u, $rad);
        return $this->documentos->respuesta('entrevista', $this->expedientes->entrevista($rad), "Entrevista_$rad", $r->query->get('formato', 'pdf'));
    }
}
