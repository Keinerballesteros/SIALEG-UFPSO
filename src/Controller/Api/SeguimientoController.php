<?php
namespace App\Controller\Api;

use App\Service\Eliminaciones;
use App\Entity as E;
use App\Security\SialegUser;
use App\Service\Alertas;
use App\Service\Anexos;
use App\Service\Casos;
use App\Service\Contexto;
use App\Service\Documentos;
use App\Service\Entrada;
use App\Service\Firmas;
use App\Service\NivelPermiso;
use App\Service\Notificador;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Seguimiento del caso: actuaciones (con el concepto y la firma del asesor), conciliaciones y anexos (evidencias).
 */
#[Route('/api')]
class SeguimientoController extends ApiBase
{
    public const RESULTADOS_CONCILIACION = ['ACUERDO_TOTAL', 'ACUERDO_PARCIAL', 'SIN_ACUERDO', 'INASISTENCIA', 'INASISTENCIA_AMBAS'];

    public function __construct(
        private Connection $db,
        private EntityManagerInterface $em,
        private Casos $casos,
        private Contexto $ctx,
        private Anexos $anexos,
        private Firmas $firmas,
        private Notificador $notificador,
        private Eliminaciones $eliminaciones,
        private Alertas $alertas,
    ) {}

    /** @return \Symfony\Component\HttpFoundation\File\UploadedFile[] */
    private function archivos(Request $r): array
    {
        $a = $r->files->get('archivos') ?? [];
        return array_values(array_filter(is_array($a) ? $a : [$a]));
    }

    // ---------------- Actuaciones ----------------

    #[Route('/casos/{rad}/actuaciones', methods: ['POST'], requirements: ['rad' => 'ACCJD\d{12}'])]
    public function crearActuacion(string $rad, Request $r): JsonResponse
    {
        $u = $this->exigir('CASOS', NivelPermiso::AGREGAR);
        $f = $this->casos->exigirPracticanteAsignado($u, $rad);
        $d = $this->datos($r);

        $a = $this->em->wrapInTransaction(function () use ($r, $u, $rad, $f, $d) {
            $a = new E\ActuacionAdicionalProceso();
            $a->caso = $this->em->getReference(E\Caso::class, $rad);
            $a->practicante = $this->em->getReference(E\Practicante::class, (int) $f['PRAC_ASIGNADO']);
            $this->llenarActuacion($a, $d, $rad);
            $a->estado = 'PENDIENTE';
            $a->fechaRegistro = new \DateTimeImmutable();
            $this->em->persist($a);
            foreach ($this->archivos($r) as $archivo) {
                $this->anexos->guardar($archivo, $u, 'ACTUACION', $d['descripcionAnexo'] ?? '', ['caso' => $a->caso, 'actuacion' => $a]);
            }
            $this->em->flush();
            return $a;
        });

        $this->alertas->cumplir($rad, 'ACTUACION');
        $this->notificador->notificar($this->notificador->codigoAsesor((int) $f['ASES_ASIGNADO']), 'Actuación pendiente de tu firma',
            "El abogado practicante registró una actuación en el caso $rad: " . mb_substr($a->descripcion, 0, 200), "/casos/$rad?tab=actuaciones");
        return $this->json(['id' => $a->id, 'mensaje' => 'Actuación registrada. Quedó pendiente del concepto y la firma del abogado asesor.'], 201);
    }

    private function llenarActuacion(E\ActuacionAdicionalProceso $a, array $d, string $rad): void
    {
        $a->proceso = !empty($d['proceso']) ? $this->em->find(E\Proceso::class, (int) $d['proceso']) : null;
        if ($a->proceso && $a->proceso->caso->id !== $rad) Entrada::error('El proceso no pertenece al caso.');
        $a->fecha = Entrada::fecha($d, 'fecha', true, 'Fecha');
        if ($a->fecha > new \DateTimeImmutable('tomorrow')) Entrada::error('La fecha de la actuación no puede ser futura.');
        $a->descripcion = Entrada::texto($d, 'descripcion', 1500, true, 'Descripción de la actuación');
        // Lo que leerá el usuario en la consulta pública cuando el asesor la apruebe
        $a->infoUsuario = Entrada::texto($d, 'infoUsuario', 1000, true, 'Información para el usuario');
    }

    /** El practicante corrige la actuación (devuelta o aún sin revisar): vuelve a la revisión del asesor */
    #[Route('/actuaciones/{id<\d+>}/editar', methods: ['POST'])]
    public function editarActuacion(int $id, Request $r): JsonResponse
    {
        $u = $this->exigir('CASOS', NivelPermiso::AGREGAR);
        $a = $this->em->find(E\ActuacionAdicionalProceso::class, $id) ?? throw $this->createNotFoundException('Actuación no encontrada.');
        $rad = $a->caso->id;
        $f = $this->casos->exigirPracticanteAsignado($u, $rad);
        if ($a->estado === 'APROBADA') throw new ConflictHttpException('La actuación ya fue firmada por el abogado asesor.');
        $d = $this->datos($r);
        $this->em->wrapInTransaction(function () use ($r, $u, $a, $d, $rad) {
            $this->llenarActuacion($a, $d, $rad);
            $a->estado = 'PENDIENTE';
            foreach ($this->archivos($r) as $archivo) {
                $this->anexos->guardar($archivo, $u, 'ACTUACION', '', ['caso' => $a->caso, 'actuacion' => $a]);
            }
            $this->em->flush();
        });
        $this->notificador->notificar($this->notificador->codigoAsesor((int) $f['ASES_ASIGNADO']), 'Actuación corregida',
            "El abogado practicante corrigió una actuación del caso $rad. Necesita tu revisión.", "/casos/$rad?tab=actuaciones");
        return $this->json(['mensaje' => 'Actuación corregida y enviada de nuevo al abogado asesor.']);
    }

    #[Route('/actuaciones/{id<\d+>}', methods: ['DELETE'])]
    public function eliminarActuacion(int $id): JsonResponse
    {
        $u = $this->exigir('CASOS', NivelPermiso::ELIMINAR);
        $a = $this->em->find(E\ActuacionAdicionalProceso::class, $id) ?? throw $this->createNotFoundException('Actuación no encontrada.');
        $this->casos->exigirPracticanteAsignado($u, $a->caso->id);
        if ($a->estado === 'APROBADA') throw new ConflictHttpException('No se puede eliminar una actuación que ya firmó el abogado asesor.');
        $rad = $a->caso->id;
        $this->em->wrapInTransaction(function () use ($u, $a, $id, $rad) {
            $this->eliminaciones->registrar($u, 'ACTUACION', $id, 'Eliminó la actuación del ' . $a->fecha->format('d/m/Y') . ': ' . mb_substr($a->descripcion, 0, 300), $rad, null,
                ['fecha' => $a->fecha->format('Y-m-d'), 'descripcion' => $a->descripcion, 'estado' => $a->estado, 'proceso' => $a->proceso?->id]);
            $n = $this->eliminaciones->anexosAPapelera($u, 'AAPR_ID', $id, 'actuación eliminada');
            $this->db->executeStatement('DELETE FROM APROBACION_ASESOR_AAPR WHERE AAPR_ID = :i', ['i' => $id]);
            $this->em->remove($a);
            $this->em->flush();
            return $n;
        });
        return $this->json(['mensaje' => 'Actuación eliminada. Queda registrada en el historial y sus soportes en la papelera de anexos.']);
    }

    /** El asesor del caso emite su concepto y firma (o la devuelve para corrección) */
    #[Route('/actuaciones/{id<\d+>}/revision', methods: ['POST'])]
    public function revisarActuacion(int $id, Request $r): JsonResponse
    {
        $u = $this->exigir('CASOS', NivelPermiso::EDITAR);
        $asesId = $this->ctx->exigirAsesor($u);
        $a = $this->em->find(E\ActuacionAdicionalProceso::class, $id) ?? throw $this->createNotFoundException('Actuación no encontrada.');
        $f = $this->casos->fila($a->caso->id);
        if ((int) $f['ASES_ASIGNADO'] !== $asesId) throw new AccessDeniedHttpException('Solo el abogado asesor asignado al caso puede firmar sus actuaciones.');
        if ($a->estado !== 'PENDIENTE') throw new ConflictHttpException($a->estado === 'APROBADA' ? 'La actuación ya fue firmada.' : 'La actuación fue devuelta: espera a que el abogado practicante la corrija.');
        $d = $this->datos($r);
        $vobo = Entrada::opcion($d, 'vobo', ['SI', 'NO'], true, 'Visto bueno');

        $x = new E\AprobacionAsesorAapr();
        $x->asesor = $this->em->getReference(E\Asesor::class, $asesId);
        $x->actuacionAdicionalProceso = $a;
        $x->vobo = $vobo;
        $x->observaciones = Entrada::texto($d, 'concepto', 1500, true, 'Concepto del abogado asesor');
        $x->fecha = new \DateTimeImmutable();
        $x->firma = $this->firmas->decodificar($d['firma'] ?? null, $vobo === 'SI', 'del abogado asesor');
        $a->estado = $vobo === 'SI' ? 'APROBADA' : 'DEVUELTA';
        $this->em->persist($x);
        $this->em->flush();

        $this->notificador->notificar($this->notificador->codigoPracticante((int) $f['PRAC_ASIGNADO']),
            $vobo === 'SI' ? 'El abogado asesor firmó tu actuación' : 'Actuación devuelta por el abogado asesor',
            "Caso {$a->caso->id}: {$x->observaciones}", "/casos/{$a->caso->id}?tab=actuaciones");
        return $this->json(['mensaje' => $vobo === 'SI' ? 'Actuación firmada.' : 'Actuación devuelta al abogado practicante.']);
    }

    // ---------------- Conciliaciones ----------------

    #[Route('/casos/{rad}/conciliaciones', methods: ['POST'], requirements: ['rad' => 'ACCJD\d{12}'])]
    public function crearConciliacion(string $rad, Request $r): JsonResponse
    {
        $u = $this->exigir('CASOS', NivelPermiso::AGREGAR);
        $f = $this->casos->exigirPracticanteAsignado($u, $rad);
        $d = $this->datos($r);
        $c = $this->em->wrapInTransaction(function () use ($r, $u, $rad, $f, $d) {
            $c = new E\Conciliacion();
            $c->caso = $this->em->getReference(E\Caso::class, $rad);
            $c->practicante = $this->em->getReference(E\Practicante::class, (int) $f['PRAC_ASIGNADO']);
            $c->fecha = Entrada::fecha($d, 'fecha', true, 'Fecha y hora');
            $c->descripcion = Entrada::texto($d, 'descripcion', 1500, true, 'Descripción');
            $c->resultado = Entrada::opcion($d, 'resultado', self::RESULTADOS_CONCILIACION, true, 'Resultado');
            $this->em->persist($c);
            foreach ($this->archivos($r) as $archivo) {
                $this->anexos->guardar($archivo, $u, 'CONSTANCIA_CONCILIACION', $d['descripcionAnexo'] ?? 'Acta / constancia de conciliación',
                    ['caso' => $c->caso, 'conciliacion' => $c]);
            }
            $this->em->flush();
            return $c;
        });
        $this->notificador->notificar($this->notificador->codigoAsesor((int) $f['ASES_ASIGNADO']), 'Conciliación registrada',
            "Se registró una conciliación en el caso $rad.", "/casos/$rad?tab=conciliaciones", false);
        return $this->json(['id' => $c->id, 'mensaje' => 'Conciliación registrada.'], 201);
    }

    #[Route('/conciliaciones/{id<\d+>}', methods: ['DELETE'])]
    public function eliminarConciliacion(int $id): JsonResponse
    {
        $u = $this->exigir('CASOS', NivelPermiso::ELIMINAR);
        $c = $this->em->find(E\Conciliacion::class, $id) ?? throw $this->createNotFoundException('Conciliación no encontrada.');
        $this->casos->exigirPracticanteAsignado($u, $c->caso->id);
        $rad = $c->caso->id;
        $this->em->wrapInTransaction(function () use ($u, $c, $id, $rad) {
            $this->eliminaciones->registrar($u, 'CONCILIACION', $id, 'Eliminó la conciliación del ' . $c->fecha->format('d/m/Y h:i a') . ' (' . str_replace('_', ' ', strtolower($c->resultado)) . '): ' . mb_substr($c->descripcion, 0, 300),
                $rad, null, ['fecha' => $c->fecha->format('Y-m-d H:i'), 'descripcion' => $c->descripcion, 'resultado' => $c->resultado]);
            $this->eliminaciones->anexosAPapelera($u, 'CONC_ID', $id, 'conciliación eliminada');
            $this->em->remove($c);
            $this->em->flush();
        });
        return $this->json(['mensaje' => 'Conciliación eliminada. Queda registrada en el historial y su constancia en la papelera de anexos.']);
    }

    // ---------------- Anexos ----------------

    #[Route('/casos/{rad}/anexos', methods: ['POST'], requirements: ['rad' => 'ACCJD\d{12}'])]
    public function subirAnexos(string $rad, Request $r): JsonResponse
    {
        $u = $this->usuario();
        $f = $this->casos->fila($rad);
        $rel = $this->casos->relacion($u, $f);
        // Durante la entrevista sube quien entrevistó; después, el practicante asignado
        $enEntrevista = in_array($f['CASO_ESTADO'], Casos::EN_ENTREVISTA, true);
        $permitido = ($enEntrevista && $rel === 'ENTREVISTADOR') || ($rel === 'PRACTICANTE' && $f['CASO_ESTADO'] !== Casos::CERRADO);
        if (!$permitido) throw new AccessDeniedHttpException('No puedes agregar anexos a este caso.');

        $d = $this->datos($r);
        $archivos = $this->archivos($r);
        if (!$archivos) Entrada::error('Selecciona al menos un archivo.');
        $vinculos = ['caso' => $this->em->getReference(E\Caso::class, $rad)];
        foreach (['audiencia' => E\Audiencia::class, 'conciliacion' => E\Conciliacion::class, 'actuacion' => E\ActuacionAdicionalProceso::class, 'proceso' => E\Proceso::class] as $k => $clase) {
            if (!empty($d[$k])) {
                $obj = $this->em->find($clase, (int) $d[$k]);
                if (!$obj || $obj->caso->id !== $rad) Entrada::error('El elemento al que vinculas el anexo no pertenece al caso.');
                $vinculos[$k] = $obj;
            }
        }
        // Descripción por archivo («descripciones», en el mismo orden) o una sola para todos («descripcion»)
        $descripciones = array_values((array) ($d['descripciones'] ?? []));
        $this->em->wrapInTransaction(function () use ($archivos, $u, $d, $vinculos, $descripciones) {
            foreach ($archivos as $i => $archivo) {
                $descripcion = trim((string) ($descripciones[$i] ?? '')) ?: (string) ($d['descripcion'] ?? '');
                $this->anexos->guardar($archivo, $u, (string) ($d['tipo'] ?? 'EVIDENCIA'), $descripcion, $vinculos);
            }
            $this->em->flush();
        });
        return $this->json(['mensaje' => count($archivos) === 1 ? 'Anexo cargado.' : count($archivos) . ' anexos cargados.'], 201);
    }

    #[Route('/anexos/{id<\d+>}', methods: ['GET'])]
    public function verAnexo(int $id, Request $r): Response
    {
        $u = $this->usuario();
        $a = $this->anexos->leer($id);
        if ($a['caso']) {
            $f = $this->casos->exigirVerEntrevista($u, $a['caso']);
            // Quien solo hizo la entrevista ve únicamente los documentos que él mismo subió
            if ($this->casos->relacion($u, $f) === 'ENTREVISTADOR' && $a['subidoPor'] !== $u->codigoUni) {
                throw new AccessDeniedHttpException('Solo puedes ver los documentos que subiste en la entrevista.');
            }
        } elseif (!$this->puede('SOLICITANTES')) {
            throw new AccessDeniedHttpException();
        }
        $enLinea = $r->query->getBoolean('ver') && preg_match('#^(image|audio|video)/|application/pdf#', $a['mime']);
        return Documentos::archivo($a['contenido'], $a['nombre'], $a['mime'], (bool) $enLinea);
    }

    #[Route('/anexos/{id<\d+>}', methods: ['DELETE'])]
    public function eliminarAnexo(int $id): JsonResponse
    {
        $u = $this->usuario();
        $an = $this->em->find(E\Anexo::class, $id) ?? throw $this->createNotFoundException('Anexo no encontrado.');
        if (!$an->caso) throw new AccessDeniedHttpException();
        $f = $this->casos->fila($an->caso->id);
        if (!$this->puedeGestionarAnexo($u, $f, $an)) {
            throw new AccessDeniedHttpException('Solo el abogado practicante que lleva el caso puede eliminar sus anexos mientras esté abierto.');
        }
        if ($an->eliminado) throw new ConflictHttpException('El anexo ya está en la papelera.');
        // Los archivos de un proceso con una actuación firmada quedan como soporte de esa firma
        if ($an->proceso && $this->db->fetchOne("SELECT COUNT(*) FROM ACTUACION_ADICIONAL_PROCESO WHERE PROC_ID = :p AND AAPR_ESTADO = 'APROBADA'", ['p' => $an->proceso->id]) > 0) {
            throw new ConflictHttpException('No se puede eliminar: el abogado asesor ya firmó una actuación de este proceso. Puedes agregar archivos nuevos.');
        }
        // No se borra: pasa a la papelera como respaldo y se puede restaurar
        $an->eliminado = true;
        $an->fechaEliminacion = new \DateTimeImmutable();
        $an->eliminadoPor = $u->codigoUni;
        $this->eliminaciones->registrar($u, 'ANEXO', $id, "Eliminó el anexo «{$an->nombreArchivo}» ({$an->descripcion}). Quedó en la papelera.", $an->caso->id);
        $this->em->flush();
        return $this->json(['mensaje' => 'Anexo enviado a la papelera. Si fue por error, puedes restaurarlo desde la pestaña Anexos.']);
    }

    /**
     * El practicante asignado gestiona todos los anexos del caso (también los que subió quien hizo la entrevista o el
     * practicante anterior). Mientras el acta está en revisión, quien entrevistó gestiona los que él mismo subió.
     */
    private function puedeGestionarAnexo(SialegUser $u, array $f, E\Anexo $an): bool
    {
        $enEntrevista = in_array($f['CASO_ESTADO'], Casos::EN_ENTREVISTA, true);
        return match ($this->casos->relacion($u, $f)) {
            'PRACTICANTE' => $f['CASO_ESTADO'] !== Casos::CERRADO,
            'ENTREVISTADOR' => $enEntrevista && $an->subidoPor === $u->codigoUni,
            default => false,
        };
    }

    /** Recupera un anexo de la papelera (quien tiene el caso o la dirección) */
    #[Route('/anexos/{id<\d+>}/restaurar', methods: ['POST'])]
    public function restaurarAnexo(int $id): JsonResponse
    {
        $u = $this->usuario();
        $an = $this->em->find(E\Anexo::class, $id) ?? throw $this->createNotFoundException('Anexo no encontrado.');
        if (!$an->caso) throw new AccessDeniedHttpException();
        if (!$an->eliminado) throw new ConflictHttpException('El anexo no está en la papelera.');
        $f = $this->casos->fila($an->caso->id);
        if ($this->casos->relacion($u, $f) !== 'DIRECTOR' && !$this->puedeGestionarAnexo($u, $f, $an)) {
            throw new AccessDeniedHttpException('Solo el abogado practicante del caso o la dirección pueden restaurar anexos.');
        }
        $an->eliminado = false;
        $an->fechaEliminacion = null;
        $an->eliminadoPor = null;
        $this->eliminaciones->registrar($u, 'RESTAURACION', $id, "Restauró el anexo «{$an->nombreArchivo}» desde la papelera.", $an->caso->id);
        $this->em->flush();
        return $this->json(['mensaje' => 'Anexo restaurado.']);
    }
}
