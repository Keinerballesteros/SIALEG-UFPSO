<?php
namespace App\Controller\Api;

use App\Entity as E;
use App\Service\Anexos;
use App\Service\Contexto;
use App\Service\Documentos;
use App\Service\Eliminaciones;
use App\Service\Entrada;
use App\Service\NivelPermiso;
use App\Service\Notificador;
use App\Service\Sql;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Coordinador(a) de convenio: observaciones, alertas y actas de los estudiantes que hacen la práctica fuera del consultorio.
 * El estudiante ve en «Práctica externa» sus observaciones y alertas (las actas son del coordinador).
 */
#[Route('/api')]
class ConvenioController extends ApiBase
{
    public function __construct(
        private Connection $db,
        private EntityManagerInterface $em,
        private Contexto $ctx,
        private Anexos $anexos,
        private Notificador $notificador,
        private Eliminaciones $eliminaciones,
    ) {}

    #[Route('/convenio/estudiantes', methods: ['GET'])]
    public function estudiantes(): JsonResponse
    {
        $this->exigir('CONVENIO');
        return $this->json(array_map(fn ($f) => ['activo' => (bool) $f['activo']] + $f, $this->db->fetchAllAssociative(
            'SELECT p.PRAC_ID AS "id", e.UECP_CODIGOUNI AS "codigo", ' . Sql::nombre('e', 'UECP') . ' AS "nombre", e.UECP_EMAIL AS "email", e.UECP_CELULAR AS "celular",
                    e.UECP_SEMESTRECURS AS "semestre", p.PRAC_LUGAREXTERNO AS "lugar", p.PRAC_ACTIVO AS "activo", p.PRAC_FECHAINICIO AS "fechaInicio",
                    (SELECT COUNT(*) FROM REGISTRO_CONVENIO r WHERE r.PRAC_ID = p.PRAC_ID AND r.RECO_TIPO = \'OBSERVACION\') AS "observaciones",
                    (SELECT COUNT(*) FROM REGISTRO_CONVENIO r WHERE r.PRAC_ID = p.PRAC_ID AND r.RECO_TIPO = \'ACTA\') AS "actas",
                    (SELECT COUNT(*) FROM REGISTRO_CONVENIO r WHERE r.PRAC_ID = p.PRAC_ID AND r.RECO_TIPO = \'ALERTA\') AS "alertas"
               FROM PRACTICANTE p JOIN TV_USUARIO_ESTUDIANTE_CON_PRERREGISTRO e ON e.UECP_CODIGOUNI = p.UECP_CODIGOUNI
              WHERE p.PRAC_EXTERNO = 1 ORDER BY p.PRAC_ACTIVO DESC, 3')));
    }

    #[Route('/convenio/estudiantes/{prac<\d+>}', methods: ['GET'])]
    public function estudiante(int $prac): JsonResponse
    {
        $this->exigir('CONVENIO');
        $this->practicanteExterno($prac);
        return $this->json($this->registros('r.PRAC_ID = :p', ['p' => $prac]));
    }

    /** Vista del estudiante: sus observaciones y alertas */
    #[Route('/convenio/mis-observaciones', methods: ['GET'])]
    public function misObservaciones(): JsonResponse
    {
        $u = $this->exigir('MICONVENIO');
        $p = $this->em->find(E\Practicante::class, $this->ctx->exigirPracticante($u));
        if (!$p->externo) throw new AccessDeniedHttpException('Este módulo es para estudiantes con práctica fuera del consultorio.');
        return $this->json(['lugar' => $p->lugarExterno, 'registros' => $this->registros("r.PRAC_ID = :p AND r.RECO_TIPO IN ('OBSERVACION', 'ALERTA')", ['p' => $p->id])]);
    }

    private function registros(string $where, array $p): array
    {
        $filas = $this->db->fetchAllAssociative(
            'SELECT r.RECO_ID AS "id", r.RECO_TIPO AS "tipo", r.RECO_RADICADO AS "radicado", r.RECO_ASUNTO AS "asunto", r.RECO_DETALLE AS "detalle", r.RECO_FECHA AS "fecha",
                    ' . Sql::nombre('u', 'UACP') . ' AS "autor"
               FROM REGISTRO_CONVENIO r JOIN COORDINADOR_CONVENIO c ON c.COCO_ID = r.COCO_ID
               JOIN TV_USUARIO_ADMINISTRATIVO_CON_PRERREGISTRO u ON u.UACP_CODIGOUNI = c.UACP_CODIGOUNI
              WHERE ' . $where . ' ORDER BY r.RECO_FECHA DESC, r.RECO_ID DESC', $p);
        foreach ($filas as &$f) {
            $f['archivos'] = $this->db->fetchAllAssociative('SELECT ARCO_ID AS "id", ARCO_NOMBRE AS "nombre", ARCO_TAMANO AS "tamano" FROM ARCHIVO_CONVENIO WHERE RECO_ID = :r ORDER BY ARCO_ID', ['r' => $f['id']]);
        }
        return $filas;
    }

    private function practicanteExterno(int $id): E\Practicante
    {
        $p = $this->em->find(E\Practicante::class, $id);
        if (!$p || !$p->externo) throw $this->createNotFoundException('El abogado practicante no realiza su práctica fuera del consultorio.');
        return $p;
    }

    /** Registra una observación, radica un acta o envía una alerta */
    #[Route('/convenio/estudiantes/{prac<\d+>}/registros', methods: ['POST'])]
    public function registrar(int $prac, Request $r): JsonResponse
    {
        $u = $this->exigir('CONVENIO', NivelPermiso::AGREGAR);
        $cocoId = $this->ctx->exigirConvenio($u);
        $p = $this->practicanteExterno($prac);
        $d = $this->datos($r);
        $tipo = Entrada::opcion($d, 'tipo', ['OBSERVACION', 'ALERTA', 'ACTA'], true, 'Tipo');
        $archivos = array_values(array_filter((array) ($r->files->get('archivos') ?? [])));
        if ($tipo === 'ACTA' && !$archivos) Entrada::error('Selecciona el archivo del acta.');
        if ($tipo === 'ALERTA') $archivos = [];   // la alerta es un mensaje

        $x = new E\RegistroConvenio();
        $x->coordinador = $this->em->getReference(E\CoordinadorConvenio::class, $cocoId);
        $x->practicante = $p;
        $x->tipo = $tipo;
        $x->asunto = Entrada::texto($d, 'asunto', 200, true, $tipo === 'ALERTA' ? 'Razón o asunto' : 'Asunto');
        $x->detalle = Entrada::texto($d, 'detalle', 3000, $tipo !== 'ACTA', $tipo === 'OBSERVACION' ? 'Observación' : 'Detalles');
        $x->fecha = new \DateTimeImmutable();
        $this->em->wrapInTransaction(function () use ($x, $archivos) {
            if ($x->tipo === 'ACTA') {
                $this->db->executeStatement('LOCK TABLE REGISTRO_CONVENIO IN EXCLUSIVE MODE');
                $base = 'ACV-' . $x->fecha->format('Y') . '-';
                $n = (int) $this->db->fetchOne('SELECT MAX(TO_NUMBER(SUBSTR(RECO_RADICADO, :p))) FROM REGISTRO_CONVENIO WHERE RECO_RADICADO LIKE :b', ['p' => strlen($base) + 1, 'b' => "$base%"]);
                $x->radicado = $base . str_pad((string) ($n + 1), 4, '0', STR_PAD_LEFT);
            }
            $this->em->persist($x);
            foreach ($archivos as $archivo) {
                $a = new E\ArchivoConvenio();
                $a->registro = $x;
                $a->mime = $this->anexos->validar($archivo);
                $a->nombre = mb_substr($archivo->getClientOriginalName(), 0, 255);
                $a->tamano = (int) $archivo->getSize();
                $a->archivo = (string) file_get_contents($archivo->getPathname());
                $this->em->persist($a);
            }
            $this->em->flush();
        });

        $codigo = $p->codigoUni;
        if ($tipo === 'OBSERVACION') {
            $this->notificador->notificar($codigo, 'Nueva observación de tu práctica externa', "{$x->asunto}: " . mb_substr($x->detalle, 0, 700), '/practica-externa');
        } elseif ($tipo === 'ALERTA') {
            $this->notificador->notificar($codigo, "Alerta: {$x->asunto}", (string) $x->detalle, '/practica-externa');
        }
        return $this->json(['id' => $x->id, 'mensaje' => match ($tipo) {
            'OBSERVACION' => 'Observación registrada y notificada al abogado practicante.',
            'ALERTA' => 'Alerta enviada al correo y a las notificaciones del abogado practicante.',
            'ACTA' => "Acta radicada con el número {$x->radicado}.",
        }], 201);
    }

    #[Route('/convenio/registros/{id<\d+>}', methods: ['DELETE'])]
    public function eliminar(int $id): JsonResponse
    {
        $u = $this->exigir('CONVENIO', NivelPermiso::ELIMINAR);
        $this->ctx->exigirConvenio($u);
        $x = $this->em->find(E\RegistroConvenio::class, $id) ?? throw $this->createNotFoundException('Registro no encontrado.');
        if ($x->tipo !== 'OBSERVACION') throw new AccessDeniedHttpException('Las actas radicadas y las alertas enviadas no se eliminan.');
        $this->em->wrapInTransaction(function () use ($u, $x, $id) {
            $this->eliminaciones->registrar($u, 'CONVENIO', $id, "Eliminó la observación de convenio «{$x->asunto}» del abogado practicante {$x->practicante->codigoUni}.", null, null,
                ['asunto' => $x->asunto, 'detalle' => $x->detalle, 'fecha' => $x->fecha->format('Y-m-d H:i')]);
            $this->db->executeStatement('DELETE FROM ARCHIVO_CONVENIO WHERE RECO_ID = :r', ['r' => $id]);
            $this->em->remove($x);
            $this->em->flush();
        });
        return $this->json(['mensaje' => 'Observación eliminada.']);
    }

    #[Route('/convenio/archivos/{id<\d+>}', methods: ['GET'])]
    public function archivo(int $id): Response
    {
        $u = $this->usuario();
        $a = $this->db->fetchAssociative('SELECT a.ARCO_NOMBRE, a.ARCO_MIME, a.ARCO_ARCHIVO, r.PRAC_ID, r.RECO_TIPO FROM ARCHIVO_CONVENIO a JOIN REGISTRO_CONVENIO r ON r.RECO_ID = a.RECO_ID WHERE a.ARCO_ID = :i', ['i' => $id])
            ?: throw $this->createNotFoundException('Archivo no encontrado.');
        $esSuyo = $u->acceso === 'PRA' && $a['RECO_TIPO'] === 'OBSERVACION' && (int) $a['PRAC_ID'] === $this->ctx->practicanteId($u);
        if (!$esSuyo && !$this->puede('CONVENIO')) throw new AccessDeniedHttpException();
        $b = $a['ARCO_ARCHIVO'];
        if (is_resource($b)) $b = stream_get_contents($b);
        return Documentos::archivo((string) $b, $a['ARCO_NOMBRE'], $a['ARCO_MIME'], (bool) preg_match('#^(image|audio|video)/(?!svg)|application/pdf#', $a['ARCO_MIME']));
    }
}
