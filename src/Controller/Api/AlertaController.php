<?php
namespace App\Controller\Api;

use App\Entity as E;
use App\Service\Alertas;
use App\Service\Casos;
use App\Service\Contexto;
use App\Service\Entrada;
use App\Service\Expedientes;
use App\Service\NivelPermiso;
use App\Service\Notificador;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Alertas personalizadas del asesor para exigir una actuación o un proceso dentro de un plazo.
 */
#[Route('/api')]
class AlertaController extends ApiBase
{
    public function __construct(private EntityManagerInterface $em, private Casos $casos, private Contexto $ctx, private Notificador $notificador, private Alertas $alertas) {}

    #[Route('/casos/{rad}/alertas', methods: ['POST'], requirements: ['rad' => 'ACCJD\d{12}'])]
    public function crear(string $rad, Request $r): JsonResponse
    {
        $u = $this->exigir('CASOS', NivelPermiso::EDITAR);
        $asesId = $this->ctx->exigirAsesor($u);
        $f = $this->casos->fila($rad);
        if ((int) $f['ASES_ASIGNADO'] !== $asesId) throw new AccessDeniedHttpException('Solo el abogado asesor del caso puede enviar alertas.');
        $this->casos->exigirEstado($f, Casos::ACTIVOS);
        $d = $this->datos($r);
        // El plazo lo decide el asesor
        $dias = Entrada::entero($d, 'dias') ?? 0;
        if ($dias < 1 || $dias > Alertas::DIAS_MAXIMO) Entrada::error('El plazo debe estar entre 1 y ' . Alertas::DIAS_MAXIMO . ' días.');

        $a = new E\AlertaCaso();
        $a->caso = $this->em->getReference(E\Caso::class, $rad);
        $a->asesor = $this->em->getReference(E\Asesor::class, $asesId);
        $a->tipo = Entrada::opcion($d, 'tipo', array_keys(Alertas::TIPOS), true, 'Qué debe presentar');
        $a->mensaje = Entrada::texto($d, 'mensaje', 1500, true, 'Mensaje para el abogado practicante');
        $a->dias = $dias;
        $a->fecha = new \DateTimeImmutable();
        $a->fechaLimite = new \DateTimeImmutable("today +$dias days");
        $a->recordatorio = $dias <= 3;   // el recordatorio de 3 días antes llegaría junto con la alerta
        $this->em->persist($a);
        $this->em->flush();
        $suspendido = $this->alertas->actualizarEstado($rad) === Casos::SUSPENDIDO;

        $aviso = $suspendido ? ' El caso queda suspendido hasta que lo presentes.' : '';
        $this->notificador->notificar($this->notificador->codigoPracticante((int) $f['PRAC_ASIGNADO']), $suspendido ? 'Alerta de tu abogado asesor: caso suspendido' : 'Alerta de tu abogado asesor',
            "Caso $rad: debes presentar " . Alertas::TIPOS[$a->tipo] . ' hasta el ' . Expedientes::fechaLarga($a->fechaLimite) . ".$aviso " . mb_substr($a->mensaje, 0, 650), "/casos/$rad?tab=alertas");
        if ($suspendido) {
            $this->notificador->notificar($this->notificador->directores(), 'Caso suspendido', "El abogado asesor dio un plazo de $dias días en el caso $rad: queda suspendido hasta que se presente lo solicitado.", "/casos/$rad", false);
        }
        return $this->json(['id' => $a->id, 'mensaje' => 'Alerta enviada al abogado practicante. Plazo: ' . Expedientes::fechaLarga($a->fechaLimite) . '.' . ($suspendido ? ' El caso quedó suspendido.' : '')], 201);
    }

    #[Route('/alertas/{id<\d+>}/cancelar', methods: ['POST'])]
    public function cancelar(int $id): JsonResponse
    {
        $u = $this->exigir('CASOS', NivelPermiso::EDITAR);
        $a = $this->em->find(E\AlertaCaso::class, $id) ?? throw $this->createNotFoundException('Alerta no encontrada.');
        $f = $this->casos->fila($a->caso->id);
        if ((int) $f['ASES_ASIGNADO'] !== $this->ctx->exigirAsesor($u)) throw new AccessDeniedHttpException('Solo el abogado asesor del caso puede cancelar la alerta.');
        if ($a->estado !== 'ACTIVA') throw new ConflictHttpException('La alerta ya no está activa.');
        $a->estado = 'CANCELADA';
        $a->fechaFin = new \DateTimeImmutable();
        $this->em->flush();
        $reactivado = $this->alertas->actualizarEstado($a->caso->id) === Casos::EN_TRAMITE;
        $this->notificador->notificar($this->notificador->codigoPracticante((int) $f['PRAC_ASIGNADO']), 'Alerta cancelada', "El abogado asesor canceló una alerta del caso {$a->caso->id}.", "/casos/{$a->caso->id}?tab=alertas", false);
        return $this->json(['mensaje' => 'Alerta cancelada.' . ($reactivado ? ' El caso volvió a estar en trámite.' : '')]);
    }
}
