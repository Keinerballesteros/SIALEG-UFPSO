<?php
namespace App\Controller\Api;

use App\Entity\FirmaUsuario;
use App\Entity\UsuarioAdministrativo;
use App\Entity\UsuarioEstudiante;
use App\Security\SialegUser;
use App\Service\Contexto;
use App\Service\Entrada;
use App\Service\Firmas;
use App\Service\Horarios;
use App\Service\NivelPermiso;
use App\Service\PermisoService;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/perfil')]
class PerfilController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private PermisoService $permisos,
        private Connection $db,
        private Contexto $ctx,
        private Firmas $firmas,
        private Horarios $horarios,
    ) {}

    #[Route('', methods: ['GET'])]
    public function __invoke(#[CurrentUser] SialegUser $user): JsonResponse
    {
        $this->permisos->exigir($user, 'PERFIL', NivelPermiso::VER);

        // El perfil siempre es el del usuario en sesión: nunca se recibe un id por la URL
        $u = $user->tipo === 'ESTUDIANTE'
            ? $this->em->find(UsuarioEstudiante::class, $user->codigoUni)
            : $this->em->find(UsuarioAdministrativo::class, $user->codigoUni);

        if (!$u) {
            throw $this->createNotFoundException('No se encontró el usuario.');
        }

        $nombre = trim(implode(' ', array_filter([
            $u->nombre1, $u->nombre2, $u->apellido1, $u->apellido2,
        ])));

        // Casos en trámite según el rol (practicante asignado / asesor asignado / todos para la dirección)
        $casos = match ($user->acceso) {
            'PRA' => $this->contar('x.PRAC_ID = :i', $this->ctx->practicanteId($user)),
            'ASE' => $this->contar('x.ASES_ID = :i', $this->ctx->asesorId($user)),
            'COO', 'CRD', 'SEC' => (int) $this->db->fetchOne("SELECT COUNT(*) FROM CASO WHERE CASO_ESTADO IN ('EN_TRAMITE', 'SUSPENDIDO', 'SOLICITUD_CIERRE')"),
            default => null,
        };

        return $this->json([
            'nombre'         => $nombre,
            'cargo'          => $u->acceso->nombre,   // Director, Estudiante, Secretaria...
            'documento'      => $u->nrodi,
            'codigo'         => $u->codigoUni,
            'email'          => $u->email,
            'celular'        => $u->celular,
            'semestre'       => $u instanceof UsuarioEstudiante ? $u->semestrecurs : null,
            'casosEnTramite' => $casos,
            'horario'        => $user->acceso === 'PRA' ? $this->horarios->de($this->ctx->practicanteId($user)) : null,
            'tieneFirma'     => (bool) $this->db->fetchOne('SELECT 1 FROM FIRMA_USUARIO WHERE FIUS_CODIGOUNI = :c', ['c' => $user->codigoUni]),
        ]);
    }

    /** Turnos que abrió la dirección (con sus cupos) y el que eligió el estudiante */
    #[Route('/horario', methods: ['GET'])]
    public function horario(#[CurrentUser] SialegUser $user): JsonResponse
    {
        $prac = $this->ctx->exigirPracticante($user);
        return $this->json(['abierto' => $this->horarios->abierto(), 'turnos' => $this->horarios->turnos($prac), 'turno' => $this->horarios->turnoDe($prac), 'horario' => $this->horarios->de($prac)]);
    }

    /** Cada estudiante escoge su turno (uno por semana) mientras la inscripción esté abierta y haya cupo */
    #[Route('/horario', methods: ['PUT'])]
    public function guardarHorario(#[CurrentUser] SialegUser $user, Request $r): JsonResponse
    {
        $prac = $this->ctx->exigirPracticante($user);
        if (!$this->horarios->abierto()) Entrada::error('La dirección cerró la inscripción de horarios. Si necesitas cambiar tu turno, pídeselo a la directora.');
        $turno = Entrada::entero(json_decode($r->getContent() ?: '[]', true) ?? [], 'turno') ?? Entrada::error('Escoge un turno.');
        $this->db->transactional(fn () => $this->horarios->asignar($prac, $turno));
        return $this->json(['mensaje' => 'Horario guardado.']);
    }

    private function contar(string $cond, ?int $id): ?int
    {
        if (!$id) return 0;
        return (int) $this->db->fetchOne(
            "SELECT COUNT(*) FROM ASIGNACION_CASO x JOIN CASO c ON c.CASO_RADICADO = x.CASO_RADICADO
              WHERE $cond AND x.ASCA_ACTIVA = 1 AND c.CASO_ESTADO IN ('EN_TRAMITE', 'SUSPENDIDO', 'SOLICITUD_CIERRE')", ['i' => $id]);
    }

    /** Firma guardada del usuario: se reutiliza al aprobar entrevistas, actuaciones y cierres */
    #[Route('/firma', methods: ['GET'])]
    public function firma(#[CurrentUser] SialegUser $user): JsonResponse
    {
        $f = $this->em->find(FirmaUsuario::class, $user->codigoUni);
        return $this->json(['firma' => $f ? Firmas::aDataUri($f->imagen) : null, 'fecha' => $f?->fecha->format('Y-m-d H:i:s')]);
    }

    /** Cada usuario tiene una sola firma: para registrar otra debe eliminar primero la actual. La secretaría no firma. */
    #[Route('/firma', methods: ['PUT'])]
    public function guardarFirma(#[CurrentUser] SialegUser $user, Request $r): JsonResponse
    {
        if ($user->acceso === 'SEC') {
            throw new AccessDeniedHttpException('La secretaría no registra firma en el consultorio.');
        }
        if ($this->em->find(FirmaUsuario::class, $user->codigoUni)) {
            throw new ConflictHttpException('Ya tienes una firma registrada. Elimínala antes de registrar otra.');
        }
        $d = json_decode($r->getContent() ?: '[]', true) ?? [];
        $bin = $this->firmas->decodificar($d['firma'] ?? null);
        $f = new FirmaUsuario();
        $f->id = $user->codigoUni;
        $f->imagen = $bin;
        $f->fecha = new \DateTimeImmutable();
        $this->em->persist($f);
        $this->em->flush();
        return $this->json(['mensaje' => 'Firma guardada.']);
    }

    #[Route('/firma', methods: ['DELETE'])]
    public function eliminarFirma(#[CurrentUser] SialegUser $user): JsonResponse
    {
        $this->db->executeStatement('DELETE FROM FIRMA_USUARIO WHERE FIUS_CODIGOUNI = :c', ['c' => $user->codigoUni]);
        return $this->json(['mensaje' => 'Firma eliminada.']);
    }
}
