<?php
namespace App\Controller\Api;

use App\Service\Entrada;
use App\Service\Horarios;
use App\Service\NivelPermiso;
use App\Service\Notificador;
use App\Service\Sql;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Módulo Horario (directora): abre los turnos en que los estudiantes pueden asistir, abre o cierra la inscripción
 * y mueve a cualquier estudiante a otro turno.
 */
#[Route('/api/horario')]
class HorarioController extends ApiBase
{
    public function __construct(private Connection $db, private Horarios $horarios, private Notificador $notificador) {}

    #[Route('', methods: ['GET'])]
    public function ver(): JsonResponse
    {
        $this->exigir('HORARIO');
        return $this->json([
            'abierto' => $this->horarios->abierto(),
            'turnos' => $this->horarios->turnos(),
            'practicantes' => array_map(fn ($p) => ['id' => (int) $p['id'], 'externo' => (bool) $p['externo'], 'turno' => $p['turno'] === null ? null : (int) $p['turno']] + $p, $this->db->fetchAllAssociative(
                'SELECT p.PRAC_ID AS "id", p.UECP_CODIGOUNI AS "codigo", ' . Sql::nombre('e', 'UECP') . ' AS "nombre", e.UECP_SEMESTRECURS AS "semestre",
                        p.PRAC_EXTERNO AS "externo", p.PRAC_LUGAREXTERNO AS "lugarExterno", h.TUHO_ID AS "turno"
                   FROM PRACTICANTE p JOIN TV_USUARIO_ESTUDIANTE_CON_PRERREGISTRO e ON e.UECP_CODIGOUNI = p.UECP_CODIGOUNI
                   LEFT JOIN HORARIO_PRACTICANTE h ON h.PRAC_ID = p.PRAC_ID
                  WHERE p.PRAC_ACTIVO = 1 ORDER BY 3')),
        ]);
    }

    /** Abre o cierra el periodo en que los estudiantes escogen o cambian su turno */
    #[Route('/inscripcion', methods: ['PUT'])]
    public function inscripcion(Request $r): JsonResponse
    {
        $this->exigir('HORARIO', NivelPermiso::EDITAR);
        $abierto = (bool) ($this->datos($r)['abierto'] ?? false);
        $antes = $this->horarios->abierto();
        $this->horarios->abrir($abierto);
        if ($abierto && !$antes) {
            $codigos = $this->db->fetchFirstColumn('SELECT UECP_CODIGOUNI FROM PRACTICANTE WHERE PRAC_ACTIVO = 1 AND PRAC_EXTERNO = 0');
            if ($codigos) $this->notificador->notificar($codigos, 'Inscripción de horarios abierta', 'La dirección abrió la inscripción: escoge o cambia tu turno en tu perfil.', '/perfil', false);
        }
        return $this->json(['mensaje' => $abierto ? 'Inscripción abierta: los abogados practicantes ya pueden escoger su turno.' : 'Inscripción cerrada: los turnos quedan como están.']);
    }

    /** Abre turnos: días, rango de horas, duración de cada turno (1 hora, 2 horas…) y cupo */
    #[Route('/turnos', methods: ['POST'])]
    public function crear(Request $r): JsonResponse
    {
        $this->exigir('HORARIO', NivelPermiso::AGREGAR);
        $d = $this->datos($r);
        $n = $this->db->transactional(fn () => $this->horarios->crear((array) ($d['dias'] ?? []), (string) ($d['desde'] ?? ''), (string) ($d['hasta'] ?? ''),
            (int) ($d['duracion'] ?? 0), (int) ($d['cupo'] ?? 0)));
        return $this->json(['mensaje' => $n === 1 ? 'Turno abierto.' : "$n turnos abiertos."], 201);
    }

    #[Route('/turnos/{id<\d+>}', methods: ['PUT'])]
    public function editar(int $id, Request $r): JsonResponse
    {
        $this->exigir('HORARIO', NivelPermiso::EDITAR);
        $d = $this->datos($r);
        $this->db->transactional(fn () => $this->horarios->editar($id, (string) ($d['inicio'] ?? ''), (string) ($d['fin'] ?? ''), (int) ($d['cupo'] ?? 0)));
        return $this->json(['mensaje' => 'Turno actualizado.']);
    }

    #[Route('/turnos/{id<\d+>}', methods: ['DELETE'])]
    public function eliminar(int $id): JsonResponse
    {
        $this->exigir('HORARIO', NivelPermiso::ELIMINAR);
        $this->db->transactional(fn () => $this->horarios->eliminar($id));
        return $this->json(['mensaje' => 'Turno eliminado.']);
    }

    /** Mueve a un estudiante a otro turno (o le quita el turno con turno = null) y se le avisa */
    #[Route('/practicantes/{prac<\d+>}', methods: ['PUT'])]
    public function mover(int $prac, Request $r): JsonResponse
    {
        $this->exigir('HORARIO', NivelPermiso::EDITAR);
        $codigo = $this->db->fetchOne('SELECT UECP_CODIGOUNI FROM PRACTICANTE WHERE PRAC_ID = :p AND PRAC_ACTIVO = 1', ['p' => $prac])
            ?: throw $this->createNotFoundException('El abogado practicante no existe o está inactivo.');
        $turno = Entrada::entero($this->datos($r), 'turno');
        $this->db->transactional(fn () => $this->horarios->asignar($prac, $turno));
        if ($turno) {
            $t = $this->horarios->turno($turno);
            $texto = Horarios::nombre((int) $t['TUHO_DIA'], $t['TUHO_INICIO'], $t['TUHO_FIN']);
            $this->notificador->notificar($codigo, 'La dirección cambió tu horario', "Tu turno en el consultorio ahora es: $texto", '/perfil');
            return $this->json(['mensaje' => "Turno cambiado ($texto). Se le avisó al abogado practicante."]);
        }
        $this->notificador->notificar($codigo, 'La dirección quitó tu turno', 'Escoge un nuevo turno en tu perfil cuando la inscripción esté abierta.', '/perfil');
        return $this->json(['mensaje' => 'Se le quitó el turno al abogado practicante.']);
    }
}
