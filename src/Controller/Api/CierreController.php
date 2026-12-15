<?php
namespace App\Controller\Api;

use App\Entity as E;
use App\Service\Anexos;
use App\Service\Casos;
use App\Service\Contexto;
use App\Service\Documentos;
use App\Service\Entrada;
use App\Service\Expedientes;
use App\Service\Firmas;
use App\Service\NivelPermiso;
use App\Service\Notificador;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Cierre del caso (plantilla de solicitud de cierre de casos y procesos):
 * practicante solicita → asesor aprueba y firma → dirección aprueba y firma → caso CERRADO.
 */
#[Route('/api')]
class CierreController extends ApiBase
{
    public function __construct(
        private Connection $db,
        private EntityManagerInterface $em,
        private Casos $casos,
        private Contexto $ctx,
        private Anexos $anexos,
        private Firmas $firmas,
        private Notificador $notificador,
        private Documentos $documentos,
        private Expedientes $expedientes,
    ) {}

    /** Requisitos para poder solicitar el cierre */
    private function requisitos(string $rad, array $f): array
    {
        $faltantes = [];
        $conc = (int) $this->db->fetchOne('SELECT COUNT(*) FROM CONCILIACION WHERE CASO_RADICADO = :r', ['r' => $rad]);
        if ($f['CASO_CONCILIABLE'] !== 'NO' && $conc === 0) {
            $faltantes[] = 'Registrar al menos una conciliación (el caso es conciliable).';
        }
        if ($this->db->fetchOne("SELECT COUNT(*) FROM ACTUACION_ADICIONAL_PROCESO WHERE CASO_RADICADO = :r AND AAPR_ESTADO <> 'APROBADA'", ['r' => $rad]) > 0) {
            $faltantes[] = 'Todas las actuaciones deben tener el concepto y la firma del abogado asesor.';
        }
        if ($this->db->fetchOne("SELECT COUNT(*) FROM AUDIENCIA WHERE CASO_RADICADO = :r AND AUDI_ESTADO = 'PROGRAMADA'", ['r' => $rad]) > 0) {
            $faltantes[] = 'No pueden quedar audiencias programadas: registra su resultado o cancélalas.';
        }
        return $faltantes;
    }

    #[Route('/casos/{rad}/cierre/requisitos', methods: ['GET'], requirements: ['rad' => 'ACCJD\d{12}'])]
    public function verRequisitos(string $rad): JsonResponse
    {
        $u = $this->exigir('CASOS');
        $f = $this->casos->exigirVer($u, $rad);
        return $this->json(['faltantes' => $this->requisitos($rad, $f)]);
    }

    #[Route('/casos/{rad}/cierre', methods: ['POST'], requirements: ['rad' => 'ACCJD\d{12}'])]
    public function solicitar(string $rad, Request $r): JsonResponse
    {
        $u = $this->exigir('CASOS', NivelPermiso::AGREGAR);
        $f = $this->casos->exigirPracticanteAsignado($u, $rad);
        $this->casos->exigirEstado($f, [Casos::EN_TRAMITE]);
        if ($faltantes = $this->requisitos($rad, $f)) {
            throw new ConflictHttpException('Aún no se puede solicitar el cierre: ' . implode(' ', $faltantes));
        }
        $d = $this->datos($r);
        $c = $this->em->wrapInTransaction(function () use ($r, $u, $rad, $f, $d) {
            $c = new E\CierreCaso();
            $c->caso = $this->em->getReference(E\Caso::class, $rad);
            $c->practicante = $this->em->getReference(E\Practicante::class, (int) $f['PRAC_ASIGNADO']);
            $c->fecha = new \DateTimeImmutable();
            $c->conceptoPracticante = Entrada::texto($d, 'justificacion', 1500, true, 'Justificación jurídica del cierre');
            $c->medioNotificacion = Entrada::texto($d, 'medioNotificacion', 100, true, 'Medio utilizado para la notificación');
            $c->fechaAviso = Entrada::fecha($d, 'fechaAviso', true, 'Fecha del aviso');
            $c->devolucionDocumentos = Entrada::siNo($d, 'devolucionDocumentos', true, '¿Hizo devolución de documentos?');
            $c->fechaDevolucion = Entrada::fecha($d, 'fechaDevolucion', $c->devolucionDocumentos === 'SI', 'Fecha de devolución');
            $c->documentosDevueltos = Entrada::texto($d, 'documentosDevueltos', 1000, $c->devolucionDocumentos === 'SI', 'Documentos devueltos');
            $c->razonesNoDevolucion = Entrada::texto($d, 'razonesNoDevolucion', 1000, $c->devolucionDocumentos === 'NO', 'Razones por las que no se devolvieron documentos');
            $c->firmaUsuario = $this->firmas->decodificar($d['firmaUsuario'] ?? null, false);
            $c->constanciaUsuario = Entrada::texto($d, 'constanciaUsuario', 300, !$c->firmaUsuario, 'Constancia de la manifestación del usuario (si no firma)');
            $c->estado = 'REVISION_ASESOR';
            $this->em->persist($c);
            foreach (array_filter((array) ($r->files->get('archivos') ?? [])) as $archivo) {
                $this->anexos->guardar($archivo, $u, 'NOTIFICACION_CIERRE', 'Prueba de notificación del cierre', ['caso' => $c->caso, 'cierre' => $c]);
            }
            $this->em->flush();
            return $c;
        });
        $this->casos->cambiarEstado($rad, Casos::SOLICITUD_CIERRE);
        $this->notificador->notificar($this->notificador->codigoAsesor((int) $f['ASES_ASIGNADO']), 'Solicitud de cierre pendiente',
            "El abogado practicante solicitó el cierre del caso $rad. Revisa la justificación y firma.", "/casos/$rad?tab=cierre");
        return $this->json(['id' => $c->id, 'mensaje' => 'Solicitud de cierre enviada al abogado asesor.'], 201);
    }

    private function cargar(int $id): E\CierreCaso
    {
        return $this->em->find(E\CierreCaso::class, $id) ?? throw $this->createNotFoundException('Solicitud de cierre no encontrada.');
    }

    #[Route('/cierres/{id<\d+>}/revision-asesor', methods: ['POST'])]
    public function revisionAsesor(int $id, Request $r): JsonResponse
    {
        $u = $this->exigir('CASOS', NivelPermiso::EDITAR);
        $asesId = $this->ctx->exigirAsesor($u);
        $c = $this->cargar($id);
        $rad = $c->caso->id;
        $f = $this->casos->fila($rad);
        if ((int) $f['ASES_ASIGNADO'] !== $asesId) throw new AccessDeniedHttpException('Solo el abogado asesor del caso puede revisar el cierre.');
        if ($c->estado !== 'REVISION_ASESOR') throw new ConflictHttpException('La solicitud no está pendiente de revisión del abogado asesor.');
        $d = $this->datos($r);
        $vobo = Entrada::opcion($d, 'vobo', ['SI', 'NO'], true, 'Visto bueno');

        $x = new E\AprobacionAsesorCierreCaso();
        $x->asesor = $this->em->getReference(E\Asesor::class, $asesId);
        $x->cierreCaso = $c;
        $x->vobo = $vobo;
        $x->observaciones = Entrada::texto($d, 'observaciones', 1500, $vobo === 'NO', 'Observaciones');
        $x->fecha = new \DateTimeImmutable();
        $x->firma = $this->firmas->decodificar($d['firma'] ?? null, $vobo === 'SI', 'del abogado asesor');
        $c->estado = $vobo === 'SI' ? 'REVISION_DIRECTOR' : 'DEVUELTO';
        $this->em->persist($x);
        $this->em->flush();

        $estudiante = $this->notificador->codigoPracticante((int) $f['PRAC_ASIGNADO']);
        if ($vobo === 'SI') {
            $this->notificador->notificar($this->notificador->directores(), 'Cierre de caso para aprobación',
                "El abogado asesor aprobó el cierre del caso $rad. Se necesita la aprobación de la dirección.", "/casos/$rad?tab=cierre");
        } else {
            $this->casos->cambiarEstado($rad, Casos::EN_TRAMITE);
            $this->notificador->notificar($estudiante, 'Cierre devuelto por el abogado asesor', "Caso $rad: {$x->observaciones}", "/casos/$rad?tab=cierre");
        }
        return $this->json(['mensaje' => $vobo === 'SI' ? 'Cierre aprobado y enviado a la dirección.' : 'Solicitud de cierre devuelta.']);
    }

    #[Route('/cierres/{id<\d+>}/revision-director', methods: ['POST'])]
    public function revisionDirector(int $id, Request $r): JsonResponse
    {
        $u = $this->exigir('CASOS', NivelPermiso::EDITAR);
        if (!$u->esDirector()) throw new AccessDeniedHttpException('Solo el director(a) aprueba y firma los cierres.');
        $coorId = $this->ctx->exigirCoordinador($u);
        $c = $this->cargar($id);
        $rad = $c->caso->id;
        if ($c->estado !== 'REVISION_DIRECTOR') throw new ConflictHttpException('La solicitud no está pendiente de aprobación de la dirección.');
        $f = $this->casos->fila($rad);
        $d = $this->datos($r);
        $vobo = Entrada::opcion($d, 'vobo', ['SI', 'NO'], true, 'Visto bueno');

        $x = new E\AprobacionCoordinadorCaso();
        $x->coordinador = $this->em->getReference(E\Coordinador::class, $coorId);
        $x->cierreCaso = $c;
        $x->vobo = $vobo;
        $x->observaciones = Entrada::texto($d, 'observaciones', 1500, $vobo === 'NO', 'Observaciones');
        $x->fecha = new \DateTimeImmutable();
        $x->firma = $this->firmas->decodificar($d['firma'] ?? null, $vobo === 'SI', 'de la dirección');
        $c->estado = $vobo === 'SI' ? 'APROBADO' : 'DEVUELTO';
        $this->em->persist($x);
        $this->em->flush();

        $estudiante = $this->notificador->codigoPracticante((int) $f['PRAC_ASIGNADO']);
        if ($vobo === 'SI') {
            $this->db->executeStatement('UPDATE CASO SET CASO_ESTADO = :e, CASO_FECHACIERRE = SYSTIMESTAMP WHERE CASO_RADICADO = :r',
                ['e' => Casos::CERRADO, 'r' => $rad]);
            $pdf = $this->documentos->pdf('cierre', $this->expedientes->cierre($id));
            $this->db->executeStatement('UPDATE CIERRE_CASO SET CICA_ARCHIVO = :b WHERE CICA_ID = :i', ['b' => $pdf, 'i' => $id], ['b' => ParameterType::LARGE_OBJECT]);
            $this->notificador->notificar(array_filter([$estudiante, $this->notificador->codigoAsesor((int) $f['ASES_ASIGNADO'])]),
                'Caso cerrado', "La dirección aprobó el cierre del caso $rad. El expediente quedó archivado.", "/casos/$rad");
        } else {
            $this->casos->cambiarEstado($rad, Casos::EN_TRAMITE);
            $this->notificador->notificar($estudiante, 'Cierre devuelto por la dirección', "Caso $rad: {$x->observaciones}", "/casos/$rad?tab=cierre");
        }
        return $this->json(['mensaje' => $vobo === 'SI' ? 'Caso cerrado.' : 'Solicitud de cierre devuelta.']);
    }

    #[Route('/cierres/{id<\d+>}/documento', methods: ['GET'])]
    public function documento(int $id, Request $r): Response
    {
        $u = $this->exigir('CASOS');
        $c = $this->cargar($id);
        $this->casos->exigirVer($u, $c->caso->id);
        return $this->documentos->respuesta('cierre', $this->expedientes->cierre($id), "Cierre_{$c->caso->id}", $r->query->get('formato', 'pdf'));
    }
}
