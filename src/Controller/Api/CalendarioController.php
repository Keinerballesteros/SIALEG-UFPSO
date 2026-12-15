<?php
namespace App\Controller\Api;

use App\Service\Alertas;
use App\Service\Contexto;
use App\Service\Horarios;
use App\Service\Sql;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Calendario. Estudiante: sus audiencias, los plazos que le fijó el asesor, sus correcciones y su horario semanal.
 * Asesor: lo mismo de los estudiantes de sus casos y lo que le falta revisar o firmar.
 * Dirección y coordinación: todo el consultorio y lo que le falta aprobar, asignar o responder.
 */
class CalendarioController extends ApiBase
{
    public function __construct(private Connection $db, private Contexto $ctx, private Horarios $horarios) {}

    #[Route('/api/calendario', methods: ['GET'])]
    public function __invoke(Request $r): JsonResponse
    {
        $u = $this->exigir('CALENDARIO');
        [$vista, $filtro, $id] = match ($u->acceso) {
            'PRA' => ['PRACTICANTE', 'AND s.PRAC_ID = :p', $this->ctx->exigirPracticante($u)],
            'ASE' => ['ASESOR', 'AND s.ASES_ID = :p', $this->ctx->exigirAsesor($u)],
            'COO', 'CRD' => ['DIRECCION', '', $this->ctx->exigirCoordinador($u)],
            default => throw new AccessDeniedHttpException('El calendario es para estudiantes, asesores, coordinación y dirección.'),
        };
        $equipo = $vista !== 'PRACTICANTE';

        // Mes visible, con la semana anterior y la siguiente para completar la cuadrícula
        $mes = (string) $r->query->get('mes', '');
        $inicio = new \DateTimeImmutable((preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes) ? $mes : date('Y-m')) . '-01');
        $p = ($filtro ? ['p' => $id] : []) + ['d' => $inicio->modify('-7 days')->format('Y-m-d'), 'h' => $inicio->modify('+1 month +7 days')->format('Y-m-d')];
        $rango = fn (string $col) => "$col >= TO_DATE(:d, 'YYYY-MM-DD') AND $col < TO_DATE(:h, 'YYYY-MM-DD')";
        $mios = "JOIN ASIGNACION_CASO s ON s.CASO_RADICADO = x.CASO_RADICADO AND s.ASCA_ACTIVA = 1 $filtro JOIN CASO c ON c.CASO_RADICADO = x.CASO_RADICADO AND c.CASO_ESTADO <> 'CERRADO' "
            . Sql::joinPracticante('s.PRAC_ID', 'pe');
        $quien = Sql::nombre('pe', 'UECP') . ' AS ESTUDIANTE';

        $eventos = [];
        foreach ($this->db->fetchAllAssociative(
            'SELECT x.AUDI_ID, x.AUDI_FECHA, x.AUDI_LUGAR, x.AUDI_ESTADO, x.CASO_RADICADO, ' . Sql::tipoAudiencia('x', 't') . " AS TIPO, $quien
               FROM AUDIENCIA x JOIN TIPO_AUDIENCIA t ON t.TIAU_ID = x.TIAU_ID $mios
              WHERE x.AUDI_ESTADO <> 'CANCELADA' AND " . $rango('x.AUDI_FECHA'), $p) as $f) {
            $eventos[] = ['id' => 'a' . $f['AUDI_ID'], 'tipo' => 'AUDIENCIA', 'fecha' => $f['AUDI_FECHA'], 'conHora' => true, 'titulo' => $f['TIPO'], 'detalle' => $f['AUDI_LUGAR'],
                'estado' => $f['AUDI_ESTADO'], 'caso' => $f['CASO_RADICADO'], 'estudiante' => $equipo ? $f['ESTUDIANTE'] : null, 'url' => "/casos/{$f['CASO_RADICADO']}?tab=audiencias"];
        }
        foreach ($this->db->fetchAllAssociative(
            "SELECT x.ALCA_ID, x.ALCA_TIPO, x.ALCA_MENSAJE, x.ALCA_FECHALIMITE, x.ALCA_ESTADO, x.CASO_RADICADO, $quien FROM ALERTA_CASO x $mios
              WHERE x.ALCA_ESTADO <> 'CANCELADA' AND " . $rango('x.ALCA_FECHALIMITE'), $p) as $f) {
            $eventos[] = ['id' => 'p' . $f['ALCA_ID'], 'tipo' => 'PLAZO', 'fecha' => $f['ALCA_FECHALIMITE'], 'conHora' => false, 'titulo' => 'Entregar ' . Alertas::TIPOS[$f['ALCA_TIPO']], 'detalle' => $f['ALCA_MENSAJE'],
                'estado' => $f['ALCA_ESTADO'], 'caso' => $f['CASO_RADICADO'], 'estudiante' => $equipo ? $f['ESTUDIANTE'] : null, 'url' => "/casos/{$f['CASO_RADICADO']}?tab=alertas"];
        }
        usort($eventos, fn ($a, $b) => $a['fecha'] <=> $b['fecha']);

        return $this->json([
            'vista' => $vista,
            'mes' => $inicio->format('Y-m'),
            'eventos' => $eventos,
            'pendientes' => $equipo ? $this->pendientesEquipo($u->acceso, $filtro ? $id : null, $mios, $quien) : $this->pendientes($id, $mios),
            'horario' => $equipo ? [] : $this->horarios->de($id),
        ]);
    }

    /**
     * Lo que el asesor o la dirección tienen por revisar, firmar, aprobar o asignar, y los plazos vencidos de sus estudiantes.
     * @param int|null $asesId solo para el asesor: limita todo a sus casos
     */
    private function pendientesEquipo(string $acceso, ?int $asesId, string $mios, string $quien): array
    {
        $p = $asesId ? ['p' => $asesId] : [];
        $r = [];
        $agregar = function (string $tipo, string $titulo, string $sql, callable $f) use (&$r, $p) {
            foreach ($this->db->fetchAllAssociative($sql, $p) as $x) $r[] = ['tipo' => $tipo, 'titulo' => $titulo] + $f($x);
        };
        $corto = fn (?string $t) => $t === null ? null : mb_substr($t, 0, 160);
        $caso = fn (string $tab) => fn ($x) => ['detalle' => $corto($x['DETALLE'] ?? null), 'estudiante' => $x['ESTUDIANTE'] ?? null, 'fecha' => $x['FECHA'], 'caso' => $x['CASO_RADICADO'], 'url' => "/casos/{$x['CASO_RADICADO']}?tab=$tab"];
        $entrevista = fn ($x) => ['detalle' => null, 'estudiante' => $x['ESTUDIANTE'] ?? null, 'fecha' => $x['FECHA'], 'caso' => $x['CASO_RADICADO'], 'url' => "/entrevistas/{$x['CASO_RADICADO']}"];
        $consulta = fn ($x) => ['detalle' => $corto($x['DETALLE']), 'estudiante' => $x['ESTUDIANTE'], 'fecha' => $x['FECHA'], 'caso' => null, 'url' => "/consultas?id={$x['CONS_ID']}"];
        $deConsulta = 'FROM CONSULTA x ' . Sql::joinPracticante('x.PRAC_ID', 'pe');

        if ($acceso === 'ASE') {
            $agregar('REVISAR', 'Firmar o devolver actuación', "SELECT x.CASO_RADICADO, x.AAPR_DESCRIPCION AS DETALLE, x.AAPR_FECHAREGI AS FECHA, $quien FROM ACTUACION_ADICIONAL_PROCESO x $mios WHERE x.AAPR_ESTADO = 'PENDIENTE'", $caso('actuaciones'));
            $agregar('REVISAR', 'Revisar y firmar entrevista', "SELECT x.CASO_RADICADO, x.CASO_FECHAREGI AS FECHA, $quien FROM CASO x $mios WHERE x.CASO_ESTADO = 'REVISION_ASESOR'", $entrevista);
            $agregar('REVISAR', 'Revisar solicitud de cierre', "SELECT x.CASO_RADICADO, x.CICA_FECHA AS FECHA, $quien FROM CIERRE_CASO x $mios WHERE x.CICA_ESTADO = 'REVISION_ASESOR'", $caso('cierre'));
            $agregar('REVISAR', 'Revisar consulta', "SELECT x.CONS_ID, x.CONS_DESCRIPCION AS DETALLE, x.CONS_FECHAREGI AS FECHA, $quien $deConsulta WHERE x.CONS_ESTADO = 'REVISION_ASESOR' AND x.ASES_ID = :p", $consulta);
        }
        if ($acceso === 'COO') {
            $agregar('REVISAR', 'Revisar entrevista', 'SELECT x.CASO_RADICADO, a.ACRE_FECHAENVIO AS FECHA, ' . Sql::nombre('pe', 'UECP') . " AS ESTUDIANTE FROM CASO x JOIN ACTA_REPARTO_ENTREVISTA a ON a.ACRE_RADICADO = x.ACRE_RADICADO "
                . Sql::joinPracticante('a.PRAC_ID', 'pe') . " WHERE x.CASO_ESTADO = 'REVISION_DIRECTOR'", $entrevista);
            $agregar('REVISAR', 'Aprobar solicitud de cierre', "SELECT x.CASO_RADICADO, x.CICA_FECHA AS FECHA, $quien FROM CIERRE_CASO x $mios WHERE x.CICA_ESTADO = 'REVISION_DIRECTOR'", $caso('cierre'));
            $agregar('REVISAR', 'Revisar consulta', "SELECT x.CONS_ID, x.CONS_DESCRIPCION AS DETALLE, x.CONS_FECHAREGI AS FECHA, $quien $deConsulta WHERE x.CONS_ESTADO = 'REVISION_DIRECTOR'", $consulta);
        }
        if ($acceso !== 'ASE') {
            $agregar('ASIGNAR', 'Asignar abogado practicante y abogado asesor', "SELECT x.CASO_RADICADO, x.CASO_FECHAREGI AS FECHA FROM CASO x WHERE x.CASO_ESTADO = 'POR_ASIGNAR'", $entrevista);
            $agregar('ASIGNAR', 'Responder solicitud de cambio de área', "SELECT x.CASO_RADICADO, x.CAAC_FECHA AS FECHA, $quien FROM CAMBIO_AREA_CASO x $mios WHERE x.CAAC_ESTADO = 'PENDIENTE'", $caso('resumen'));
        }
        // Lo que tienen atrasado los estudiantes a su cargo
        $agregar('PLAZO_VENCIDO', 'Plazo vencido del abogado practicante', "SELECT x.CASO_RADICADO, x.ALCA_MENSAJE AS DETALLE, x.ALCA_FECHALIMITE AS FECHA, $quien FROM ALERTA_CASO x $mios WHERE x.ALCA_ESTADO = 'ACTIVA' AND x.ALCA_FECHALIMITE < TRUNC(SYSDATE)", $caso('alertas'));
        $agregar('RESULTADO', 'Audiencia sin resultado registrado', "SELECT x.CASO_RADICADO, x.AUDI_FECHA AS FECHA, $quien FROM AUDIENCIA x $mios WHERE x.AUDI_ESTADO = 'PROGRAMADA' AND x.AUDI_FECHA < SYSDATE", $caso('audiencias'));
        usort($r, fn ($a, $b) => ($a['fecha'] ?? '9') <=> ($b['fecha'] ?? '9'));
        return $r;
    }

    /** Lo que el estudiante tiene por hacer ahora, sin importar el mes que esté mirando */
    private function pendientes(int $prac, string $mios): array
    {
        $p = ['p' => $prac];
        $r = [];
        $agregar = function (string $tipo, string $sql, callable $f) use (&$r, $p) {
            foreach ($this->db->fetchAllAssociative($sql, $p) as $x) $r[] = ['tipo' => $tipo] + $f($x);
        };
        $corto = fn (?string $t) => mb_substr((string) $t, 0, 160);

        $agregar('PLAZO_VENCIDO', "SELECT x.* FROM ALERTA_CASO x $mios WHERE x.ALCA_ESTADO = 'ACTIVA' AND x.ALCA_FECHALIMITE < TRUNC(SYSDATE)",
            fn ($x) => ['titulo' => 'Plazo vencido: entregar ' . Alertas::TIPOS[$x['ALCA_TIPO']], 'detalle' => $corto($x['ALCA_MENSAJE']), 'fecha' => $x['ALCA_FECHALIMITE'], 'url' => "/casos/{$x['CASO_RADICADO']}?tab=alertas", 'caso' => $x['CASO_RADICADO']]);
        $agregar('RESULTADO', 'SELECT x.CASO_RADICADO, x.AUDI_FECHA, ' . Sql::tipoAudiencia('x', 't') . " AS TIPO FROM AUDIENCIA x JOIN TIPO_AUDIENCIA t ON t.TIAU_ID = x.TIAU_ID $mios WHERE x.AUDI_ESTADO = 'PROGRAMADA' AND x.AUDI_FECHA < SYSDATE",
            fn ($x) => ['titulo' => 'Registrar el resultado de la audiencia', 'detalle' => $x['TIPO'], 'fecha' => $x['AUDI_FECHA'], 'url' => "/casos/{$x['CASO_RADICADO']}?tab=audiencias", 'caso' => $x['CASO_RADICADO']]);
        $agregar('CORREGIR', "SELECT x.CASO_RADICADO, x.AAPR_DESCRIPCION, (SELECT MAX(z.AAAP_FECHA) FROM APROBACION_ASESOR_AAPR z WHERE z.AAPR_ID = x.AAPR_ID) AS FECHA FROM ACTUACION_ADICIONAL_PROCESO x $mios WHERE x.AAPR_ESTADO = 'DEVUELTA'",
            fn ($x) => ['titulo' => 'Corregir actuación', 'detalle' => $corto($x['AAPR_DESCRIPCION']), 'fecha' => $x['FECHA'], 'url' => "/casos/{$x['CASO_RADICADO']}?tab=actuaciones", 'caso' => $x['CASO_RADICADO']]);
        $agregar('CORREGIR', "SELECT c.CASO_RADICADO, (SELECT MAX(F) FROM (SELECT z.AASA_FECHA F, z.ACRE_RADICADO R FROM APROBACION_ASESOR_ACTA z UNION ALL SELECT y.APCA_FECHA, y.ACRE_RADICADO FROM APROBACION_COORDINADOR_ACTA y) w WHERE w.R = a.ACRE_RADICADO) AS FECHA
                                FROM CASO c JOIN ACTA_REPARTO_ENTREVISTA a ON a.ACRE_RADICADO = c.ACRE_RADICADO WHERE c.CASO_ESTADO = 'DEVUELTO' AND a.PRAC_ID = :p",
            fn ($x) => ['titulo' => 'Corregir entrevista', 'detalle' => null, 'fecha' => $x['FECHA'], 'url' => "/entrevistas/{$x['CASO_RADICADO']}", 'caso' => $x['CASO_RADICADO']]);
        $agregar('CORREGIR', "SELECT CONS_ID, CONS_DESCRIPCION, CASE CONS_DEVUELTAPOR WHEN 'ASESOR' THEN CONS_FECHAASESOR ELSE CONS_FECHADIRECTOR END AS FECHA FROM CONSULTA WHERE PRAC_ID = :p AND CONS_ESTADO = 'DEVUELTA'",
            fn ($x) => ['titulo' => 'Corregir consulta', 'detalle' => $corto($x['CONS_DESCRIPCION']), 'fecha' => $x['FECHA'], 'url' => "/consultas?id={$x['CONS_ID']}", 'caso' => null]);
        usort($r, fn ($a, $b) => ($a['fecha'] ?? '9') <=> ($b['fecha'] ?? '9'));
        return $r;
    }
}
