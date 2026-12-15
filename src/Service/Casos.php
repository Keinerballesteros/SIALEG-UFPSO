<?php
namespace App\Service;

use App\Security\SialegUser;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Reglas de acceso y lectura del expediente de un caso.
 */
final class Casos
{
    // Estados del caso
    public const BORRADOR = 'BORRADOR';                    // entrevista guardada, sin enviar
    public const REVISION_DIRECTOR = 'REVISION_DIRECTOR';  // enviada: primero la revisa la dirección
    public const POR_ASIGNAR = 'POR_ASIGNAR';              // la dirección aprobó; falta asignar abogado practicante y abogado asesor
    public const REVISION_ASESOR = 'REVISION_ASESOR';      // asignado; el abogado asesor revisa y firma la entrevista
    public const DEVUELTO = 'DEVUELTO';                    // devuelta al abogado practicante con observaciones
    public const EN_TRAMITE = 'EN_TRAMITE';                // asignado a un abogado practicante
    public const SUSPENDIDO = 'SUSPENDIDO';                // el abogado asesor dio un plazo de más de 30 días: espera la actuación o el proceso
    public const SOLICITUD_CIERRE = 'SOLICITUD_CIERRE';    // cierre en revisión
    public const CERRADO = 'CERRADO';

    public const ETIQUETAS = [
        self::BORRADOR => 'Borrador', self::REVISION_DIRECTOR => 'Revisión de dirección', self::POR_ASIGNAR => 'Pendiente de asignación',
        self::REVISION_ASESOR => 'Revisión del abogado asesor',
        self::DEVUELTO => 'Devuelto con observaciones', self::EN_TRAMITE => 'En trámite', self::SUSPENDIDO => 'Suspendido', self::SOLICITUD_CIERRE => 'Solicitud de cierre',
        self::CERRADO => 'Cerrado',
    ];

    /** El practicante puede trabajar el caso (suspendido también, para poder presentar lo que falta) */
    public const ACTIVOS = [self::EN_TRAMITE, self::SUSPENDIDO];

    /** Antes de que el asesor apruebe: el estudiante que entrevistó todavía puede corregir la entrevista */
    public const EN_ENTREVISTA = [self::BORRADOR, self::DEVUELTO, self::REVISION_DIRECTOR, self::POR_ASIGNAR, self::REVISION_ASESOR];

    public function __construct(private Connection $db, private Contexto $ctx, private Eliminaciones $eliminaciones, private Horarios $horarios) {}

    public function fila(string $rad): array
    {
        return $this->db->fetchAssociative(
            'SELECT c.CASO_RADICADO, c.CASO_ESTADO, c.ARDE_ID, c.CASO_CONCILIABLE, a.PRAC_ID AS ENTREVISTADOR, a.ARDE_ID AS AREA_ENTREVISTA,
                    a.SOLI_ID, s.PRAC_ID AS PRAC_ASIGNADO, s.ASES_ID AS ASES_ASIGNADO
               FROM CASO c
               JOIN ACTA_REPARTO_ENTREVISTA a ON a.ACRE_RADICADO = c.ACRE_RADICADO
               LEFT JOIN ASIGNACION_CASO s ON s.CASO_RADICADO = c.CASO_RADICADO AND s.ASCA_ACTIVA = 1
              WHERE c.CASO_RADICADO = :r',
            ['r' => $rad]
        ) ?: throw new NotFoundHttpException("No existe el caso $rad.");
    }

    /** Rol del usuario frente al caso: DIRECTOR, SECRETARIA, PRACTICANTE (asignado), ENTREVISTADOR, ASESOR o null */
    public function relacion(SialegUser $u, array $f): ?string
    {
        return match ($u->acceso) {
            'COO', 'CRD' => 'DIRECTOR',
            'SEC' => 'SECRETARIA',
            'PRA' => (function () use ($u, $f) {
                $p = $this->ctx->practicanteId($u);
                if ($p && (int) $f['PRAC_ASIGNADO'] === $p) return 'PRACTICANTE';
                if ($p && (int) $f['ENTREVISTADOR'] === $p) return 'ENTREVISTADOR';
                return null;
            })(),
            'ASE' => (function () use ($u, $f) {
                $a = $this->ctx->asesorId($u);
                if (!$a) return null;
                // Solo el asesor que la dirección designó
                return (int) $f['ASES_ASIGNADO'] === $a ? 'ASESOR' : null;
            })(),
            default => null,
        };
    }

    /** Ver el caso completo. Quien solo hizo la entrevista no tiene acceso al trámite que lleva otro practicante. */
    public function exigirVer(SialegUser $u, string $rad): array
    {
        $f = $this->fila($rad);
        if (!in_array($this->relacion($u, $f), ['DIRECTOR', 'SECRETARIA', 'PRACTICANTE', 'ASESOR'], true)) {
            throw new AccessDeniedHttpException('No tienes acceso a este caso.');
        }
        return $f;
    }

    /** Ver la entrevista: también quien la realizó */
    public function exigirVerEntrevista(SialegUser $u, string $rad): array
    {
        $f = $this->fila($rad);
        if (!$this->relacion($u, $f)) {
            throw new AccessDeniedHttpException('No tienes acceso a esta entrevista.');
        }
        return $f;
    }

    /** Solo el practicante asignado puede registrar actuaciones, audiencias, conciliaciones y anexos */
    public function exigirPracticanteAsignado(SialegUser $u, string $rad, bool $abierto = true): array
    {
        $f = $this->fila($rad);
        if ($this->relacion($u, $f) !== 'PRACTICANTE') {
            throw new AccessDeniedHttpException('Solo el abogado practicante asignado al caso puede realizar esta acción.');
        }
        if ($abierto && !in_array($f['CASO_ESTADO'], self::ACTIVOS, true)) {
            throw new ConflictHttpException(in_array($f['CASO_ESTADO'], self::EN_ENTREVISTA, true)
                ? 'El caso estará disponible cuando el abogado asesor apruebe la entrevista.' : 'El caso está cerrado o en solicitud de cierre.');
        }
        return $f;
    }

    public function exigirEstado(array $f, array $estados): void
    {
        if (!in_array($f['CASO_ESTADO'], $estados, true)) {
            throw new ConflictHttpException('Esta acción no está disponible en el estado actual del caso (' . (self::ETIQUETAS[$f['CASO_ESTADO']] ?? $f['CASO_ESTADO']) . ').');
        }
    }

    public function cambiarEstado(string $rad, string $estado): void
    {
        $this->db->executeStatement('UPDATE CASO SET CASO_ESTADO = :e WHERE CASO_RADICADO = :r', ['e' => $estado, 'r' => $rad]);
    }

    /** Expediente completo del caso (sin binarios) */
    public function detalle(string $rad, SialegUser $u): array
    {
        $f = $this->exigirVer($u, $rad);
        $p = ['r' => $rad];
        $miAsesor = $u->acceso === 'ASE' ? $this->ctx->asesorId($u) : null;

        $caso = $this->db->fetchAssociative(
            'SELECT c.CASO_RADICADO AS "radicado", c.CASO_ESTADO AS "estado", c.ARDE_ID AS "areaId", ar.ARDE_NOMBRE AS "area",
                    c.CASO_FECHAREGI AS "fechaRegistro", c.CASO_HECHOS AS "hechos", c.CASO_PRETENSIONES AS "pretensiones",
                    c.CASO_CUANTIA AS "cuantia", c.CASO_PROBLEMAJURI AS "problemaJuridico", c.CASO_CONCEPTOPRAC AS "conceptoPracticante",
                    c.CASO_REQPROCEDIBILIDAD AS "requisitoProcedibilidad", c.CASO_CONCILIABLE AS "conciliable",
                    c.CASO_PROCEDENTEATEN AS "procedenteAtencion", c.CASO_FECHACIERRE AS "fechaCierre"
               FROM CASO c JOIN AREA_DERECHO ar ON ar.ARDE_ID = c.ARDE_ID WHERE c.CASO_RADICADO = :r', $p);
        $caso['estadoTexto'] = self::ETIQUETAS[$caso['estado']] ?? $caso['estado'];

        $solicitante = $this->db->fetchAssociative(
            'SELECT s.SOLI_ID AS "id", ' . Sql::nombre('s', 'SOLI') . ' AS "nombre", s.TIDO_ID AS "tipoDocumento", s.SOLI_NRODI AS "documento",
                    s.SOLI_CELULAR AS "celular", s.SOLI_EMAIL AS "email", s.SOLI_DIRECCION AS "direccion", m.MUNI_NOMBRE AS "municipio"
               FROM SOLICITANTE s LEFT JOIN TVM_MUNICIPIO m ON m.MUNI_ID = s.MUNI_ID WHERE s.SOLI_ID = :s', ['s' => $f['SOLI_ID']]);

        $asignaciones = $this->db->fetchAllAssociative(
            'SELECT x.ASCA_ID AS "id", x.ASCA_FECHA AS "fecha", x.ASCA_ACTIVA AS "activa", x.ASCA_MOTIVO AS "motivo",
                    x.PRAC_ID AS "practicanteId", ' . Sql::nombre('pe', 'UECP') . ' AS "practicante", pe.UECP_CODIGOUNI AS "practicanteCodigo",
                    x.ASES_ID AS "asesorId", ' . Sql::nombre('ae', 'UACP') . ' AS "asesor"
               FROM ASIGNACION_CASO x ' . Sql::joinPracticante('x.PRAC_ID', 'pe') . ' '
            . Sql::joinAdministrativo('ASESOR', 'ASES_ID', 'x.ASES_ID', 'ae') . '
              WHERE x.CASO_RADICADO = :r ORDER BY x.ASCA_FECHA DESC, x.ASCA_ID DESC', $p);
        $actual = null;
        foreach ($asignaciones as &$a) {
            $a['activa'] = (bool) $a['activa'];
            if ($a['activa']) $actual = $a;
        }
        unset($a);

        $transferencias = $this->db->fetchAllAssociative(
            'SELECT t.ACTC_ID AS "id", t.ACTC_FECHA AS "fecha", t.ACTC_OBSERVACIONES AS "observaciones", ' . Sql::tipoTransferencia('t') . ' AS "tipo",
                    ' . Sql::nombre('o', 'UECP') . ' AS "origen", ' . Sql::nombre('d', 'UECP') . ' AS "destino"
               FROM ACTA_TRANSFERENCIA_CASO t ' . Sql::joinPracticante('t.PRAC_IDORIGEN', 'o') . ' ' . Sql::joinPracticante('t.PRAC_IDDESTINO', 'd') . '
              WHERE t.CASO_RADICADO = :r ORDER BY t.ACTC_FECHA DESC', $p);

        // Cambios de área: solicitudes del practicante (pendientes, aprobadas o rechazadas) y cambios directos de la dirección
        $cambiosArea = $this->db->fetchAllAssociative(
            'SELECT x.CAAC_ID AS "id", x.CAAC_FECHA AS "fecha", x.CAAC_MOTIVO AS "motivo", x.CAAC_ESTADO AS "estado",
                    x.CAAC_FECHARESPUESTA AS "fechaRespuesta", x.CAAC_OBSERVACIONES AS "observaciones",
                    x.ARDE_IDDESTINO AS "destinoId", o.ARDE_NOMBRE AS "origen", d.ARDE_NOMBRE AS "destino",
                    ' . Sql::nombre('pe', 'UECP') . ' AS "solicitante", ' . Sql::nombre('ae', 'UACP') . ' AS "asesor"
               FROM CAMBIO_AREA_CASO x JOIN AREA_DERECHO o ON o.ARDE_ID = x.ARDE_IDORIGEN JOIN AREA_DERECHO d ON d.ARDE_ID = x.ARDE_IDDESTINO
               ' . Sql::joinPracticante('x.PRAC_ID', 'pe') . ' ' . Sql::joinAdministrativo('ASESOR', 'ASES_ID', 'x.ASES_ID', 'ae') . '
              WHERE x.CASO_RADICADO = :r ORDER BY x.CAAC_FECHA DESC', $p);

        $procesos = $this->db->fetchAllAssociative(
            'SELECT p.PROC_ID AS "id", p.PROC_RADICADO AS "radicado", p.PROC_FECHAINICIO AS "fechaInicio", ' . Sql::despacho('p', 'd') . ' AS "despacho", p.DEJU_ID AS "despachoId",
                    ' . Sql::tipoProceso('p', 't') . ' AS "tipo", p.TIPR_ID AS "tipoId", p.PROC_TIPOOTRO AS "tipoOtro", p.PROC_DESPACHOOTRO AS "despachoOtro",
                    (SELECT COUNT(*) FROM ACTUACION_ADICIONAL_PROCESO z WHERE z.PROC_ID = p.PROC_ID AND z.AAPR_ESTADO = \'APROBADA\') AS "firmadas"
               FROM PROCESO p LEFT JOIN DESPACHO_JUDICIAL d ON d.DEJU_ID = p.DEJU_ID JOIN TIPO_PROCESO t ON t.TIPR_ID = p.TIPR_ID
              WHERE p.CASO_RADICADO = :r ORDER BY p.PROC_FECHAINICIO', $p);

        $actuaciones = $this->db->fetchAllAssociative(
            'SELECT x.AAPR_ID AS "id", x.AAPR_FECHA AS "fecha", x.AAPR_DESCRIPCION AS "descripcion", x.AAPR_ESTADO AS "estado",
                    x.AAPR_INFOUSUARIO AS "infoUsuario", x.PROC_ID AS "procesoId", ' . Sql::proceso('pr') . ' AS "proceso", ' . Sql::nombre('pe', 'UECP') . ' AS "practicante",
                    ap.AAAP_VOBO AS "vobo", ap.AAAP_OBSERVACIONES AS "concepto", ap.AAAP_FECHA AS "fechaRevision",
                    ' . Sql::nombre('ae', 'UACP') . ' AS "asesor", ap.ASES_ID AS "asesorId", CASE WHEN ap.AAAP_FIRMA IS NULL THEN 0 ELSE 1 END AS "firmada"
               FROM ACTUACION_ADICIONAL_PROCESO x ' . Sql::joinPracticante('x.PRAC_ID', 'pe') . ' LEFT JOIN PROCESO pr ON pr.PROC_ID = x.PROC_ID
               LEFT JOIN APROBACION_ASESOR_AAPR ap ON ap.AAAP_ID = (SELECT MAX(z.AAAP_ID) FROM APROBACION_ASESOR_AAPR z WHERE z.AAPR_ID = x.AAPR_ID)
               ' . Sql::joinAdministrativo('ASESOR', 'ASES_ID', 'ap.ASES_ID', 'ae') . '
              WHERE x.CASO_RADICADO = :r ORDER BY x.AAPR_FECHA, x.AAPR_ID', $p);

        $audiencias = $this->db->fetchAllAssociative(
            'SELECT a.AUDI_ID AS "id", a.AUDI_FECHA AS "fecha", a.AUDI_LUGAR AS "lugar", a.AUDI_DESCRIPCION AS "descripcion",
                    a.AUDI_ESTADO AS "estado", a.AUDI_RESULTADO AS "resultado", a.TIAU_ID AS "tipoId", ' . Sql::tipoAudiencia('a', 't') . ' AS "tipo",
                    a.AUDI_TIPOOTRO AS "tipoOtro", a.PROC_ID AS "proceso"
               FROM AUDIENCIA a JOIN TIPO_AUDIENCIA t ON t.TIAU_ID = a.TIAU_ID WHERE a.CASO_RADICADO = :r ORDER BY a.AUDI_FECHA', $p);

        $conciliaciones = $this->db->fetchAllAssociative(
            'SELECT c.CONC_ID AS "id", c.CONC_FECHA AS "fecha", c.CONC_DESCRIPCION AS "descripcion", c.CONC_RESULTADO AS "resultado",
                    ' . Sql::nombre('pe', 'UECP') . ' AS "practicante"
               FROM CONCILIACION c ' . Sql::joinPracticante('c.PRAC_ID', 'pe') . ' WHERE c.CASO_RADICADO = :r ORDER BY c.CONC_FECHA', $p);

        $cierres = $this->db->fetchAllAssociative(
            'SELECT c.CICA_ID AS "id", c.CICA_FECHA AS "fecha", c.CICA_CONCEPTOPRAC AS "justificacion", c.CICA_ESTADO AS "estado",
                    c.CICA_MEDIONOTIFICACION AS "medioNotificacion", c.CICA_FECHAAVISO AS "fechaAviso",
                    aa.AACC_VOBO AS "voboAsesor", aa.AACC_OBSERVACIONES AS "obsAsesor", aa.AACC_FECHA AS "fechaAsesor",
                    ac.APCC_VOBO AS "voboDirector", ac.APCC_OBSERVACIONES AS "obsDirector", ac.APCC_FECHA AS "fechaDirector"
               FROM CIERRE_CASO c
               LEFT JOIN APROBACION_ASESOR_CIERRE_CASO aa ON aa.AACC_ID = (SELECT MAX(z.AACC_ID) FROM APROBACION_ASESOR_CIERRE_CASO z WHERE z.CICA_ID = c.CICA_ID)
               LEFT JOIN APROBACION_COORDINADOR_CASO ac ON ac.APCC_ID = (SELECT MAX(z.APCC_ID) FROM APROBACION_COORDINADOR_CASO z WHERE z.CICA_ID = c.CICA_ID)
              WHERE c.CASO_RADICADO = :r ORDER BY c.CICA_FECHA DESC', $p);

        $anexos = $this->db->fetchAllAssociative(
            'SELECT ANEX_ID AS "id", ANEX_TIPO AS "tipo", ANEX_DESCRIPCION AS "descripcion", ANEX_NOMBREARCHIVO AS "nombre",
                    ANEX_MIME AS "mime", ANEX_TAMANO AS "tamano", ANEX_FECHAREGI AS "fecha",
                    AUDI_ID AS "audienciaId", CONC_ID AS "conciliacionId", AAPR_ID AS "actuacionId", CICA_ID AS "cierreId",
                    PROC_ID AS "procesoId",
                    (SELECT ' . Sql::proceso('pr') . ' FROM PROCESO pr WHERE pr.PROC_ID = ANEXO.PROC_ID) AS "proceso",
                    NVL((SELECT ' . Sql::nombre('ue', 'UECP') . ' FROM TV_USUARIO_ESTUDIANTE_CON_PRERREGISTRO ue WHERE ue.UECP_CODIGOUNI = ANEX_SUBIDOPOR),
                        (SELECT ' . Sql::nombre('ua', 'UACP') . ' FROM TV_USUARIO_ADMINISTRATIVO_CON_PRERREGISTRO ua WHERE ua.UACP_CODIGOUNI = ANEX_SUBIDOPOR)) AS "subidoPor"
               FROM ANEXO WHERE (CASO_RADICADO = :r OR SOLI_ID = :s) AND ANEX_ELIMINADO = 0 ORDER BY ANEX_FECHAREGI DESC', $p + ['s' => $f['SOLI_ID']]);

        // Papelera: anexos eliminados que se conservan como respaldo y se pueden restaurar
        $papelera = $this->db->fetchAllAssociative(
            'SELECT x.ANEX_ID AS "id", x.ANEX_TIPO AS "tipo", x.ANEX_DESCRIPCION AS "descripcion", x.ANEX_NOMBREARCHIVO AS "nombre",
                    x.ANEX_MIME AS "mime", x.ANEX_TAMANO AS "tamano", x.ANEX_FECHAREGI AS "fecha", x.ANEX_FECHAELIMINACION AS "fechaEliminacion",
                    NVL(' . Sql::nombre('ue', 'UECP') . ', ' . Sql::nombre('ua', 'UACP') . ') AS "eliminadoPor"
               FROM ANEXO x
               LEFT JOIN TV_USUARIO_ESTUDIANTE_CON_PRERREGISTRO ue ON ue.UECP_CODIGOUNI = x.ANEX_ELIMINADOPOR
               LEFT JOIN TV_USUARIO_ADMINISTRATIVO_CON_PRERREGISTRO ua ON ua.UACP_CODIGOUNI = x.ANEX_ELIMINADOPOR
              WHERE x.CASO_RADICADO = :r AND x.ANEX_ELIMINADO = 1 ORDER BY x.ANEX_FECHAELIMINACION DESC', $p);

        // Exigencias del asesor al practicante (con plazo)
        $alertas = $this->db->fetchAllAssociative(
            'SELECT a.ALCA_ID AS "id", a.ALCA_TIPO AS "tipo", a.ALCA_MENSAJE AS "mensaje", a.ALCA_DIAS AS "dias", a.ALCA_FECHA AS "fecha",
                    a.ALCA_FECHALIMITE AS "fechaLimite", a.ALCA_ESTADO AS "estado", a.ALCA_FECHAFIN AS "fechaFin", ' . Sql::nombre('ae', 'UACP') . ' AS "asesor"
               FROM ALERTA_CASO a ' . Sql::joinAdministrativo('ASESOR', 'ASES_ID', 'a.ASES_ID', 'ae') . ' WHERE a.CASO_RADICADO = :r ORDER BY a.ALCA_FECHA DESC, a.ALCA_ID DESC', $p);

        if ($actual) $actual['horario'] = $this->horarios->de((int) $actual['practicanteId']);
        $relacion = $this->relacion($u, $f);
        $abierto = !in_array($caso['estado'], [self::CERRADO, self::SOLICITUD_CIERRE], true);

        return [
            'caso' => $caso,
            'solicitante' => $solicitante,
            'entrevista' => $this->resumenEntrevista($rad),
            'asignacion' => $actual,
            'asignaciones' => $asignaciones,
            'transferencias' => $transferencias,
            'cambiosArea' => $cambiosArea,
            'contrapartes' => $this->contrapartes($rad),
            // Un proceso queda fijo cuando el asesor ya firmó una actuación que lo menciona
            'procesos' => array_map(fn ($x) => array_diff_key($x, ['firmadas' => 0]) + ['bloqueado' => (int) $x['firmadas'] > 0], $procesos),
            'actuaciones' => array_map(fn ($x) => array_diff_key($x, ['asesorId' => 0]) + ['firmada' => (bool) $x['firmada'], 'conceptoPropio' => $miAsesor !== null && (int) $x['asesorId'] === $miAsesor], $actuaciones),
            'audiencias' => $audiencias,
            'conciliaciones' => $conciliaciones,
            'cierres' => $cierres,
            'anexos' => $anexos,
            'papelera' => $papelera,
            'alertas' => $alertas,
            'eliminaciones' => $this->eliminaciones->listar($rad),
            'relacion' => $relacion,
            'acciones' => [
                'gestionar' => $relacion === 'PRACTICANTE' && in_array($caso['estado'], self::ACTIVOS, true),
                'activo' => in_array($caso['estado'], self::ACTIVOS, true),
                'dirigir' => $relacion === 'DIRECTOR',
                'aprobar' => $u->esDirector(),
                'alertar' => $relacion === 'ASESOR' && in_array($caso['estado'], self::ACTIVOS, true),
                'abierto' => $abierto,
            ],
        ];
    }

    public function resumenEntrevista(string $rad): array
    {
        $e = $this->db->fetchAssociative(
            'SELECT a.ACRE_RADICADO AS "radicado", a.ACRE_FECHAREGI AS "fecha", a.ARDE_ID AS "areaId", ar.ARDE_NOMBRE AS "area",
                    a.PRAC_ID AS "practicanteId", ' . Sql::nombre('pe', 'UECP') . ' AS "practicante", a.ACRE_ESVBG AS "esVbg"
               FROM ACTA_REPARTO_ENTREVISTA a JOIN CASO c ON c.ACRE_RADICADO = a.ACRE_RADICADO
               JOIN AREA_DERECHO ar ON ar.ARDE_ID = a.ARDE_ID ' . Sql::joinPracticante('a.PRAC_ID', 'pe') . '
              WHERE c.CASO_RADICADO = :r', ['r' => $rad]);
        $e['revisiones'] = $this->db->fetchAllAssociative(
            'SELECT \'ASESOR\' AS "rol", x.AASA_VOBO AS "vobo", x.AASA_OBSERVACIONES AS "observaciones", x.AASA_FECHA AS "fecha", '
            . Sql::nombre('ae', 'UACP') . ' AS "nombre"
               FROM APROBACION_ASESOR_ACTA x ' . Sql::joinAdministrativo('ASESOR', 'ASES_ID', 'x.ASES_ID', 'ae') . ' WHERE x.ACRE_RADICADO = :a
             UNION ALL
             SELECT \'DIRECTOR\', x.APCA_VOBO, x.APCA_OBSERVACIONES, x.APCA_FECHA, ' . Sql::nombre('ce', 'UACP') . '
               FROM APROBACION_COORDINADOR_ACTA x ' . Sql::joinAdministrativo('COORDINADOR', 'COOR_ID', 'x.COOR_ID', 'ce') . ' WHERE x.ACRE_RADICADO = :a
             ORDER BY 4 DESC', ['a' => $e['radicado']]);
        return $e;
    }

    public function contrapartes(string $rad): array
    {
        $filas = $this->db->fetchAllAssociative(
            'SELECT k.CONT_ID AS "id", k.CONT_TIPO AS "tipo",
                    CASE WHEN k.CONT_TIPO = \'PERSONA\' THEN ' . Sql::nombre('p', 'PERS') . ' ELSE e.ENTI_NOMBRE END AS "nombre",
                    NVL(p.TIDO_ID, e.TIDO_ID) AS "tipoDocumento", NVL(p.PERS_NRODI, e.ENTI_NRODI) AS "documento",
                    NVL(p.PERS_CELULAR, e.ENTI_CELULAR) AS "celular", NVL(p.PERS_EMAIL, e.ENTI_EMAIL) AS "email",
                    NVL(p.PERS_DIRECCION, e.ENTI_DIRECCION) AS "direccion", e.ENTI_ID AS "entidadId"
               FROM CONTRAPARTE_CASO cc JOIN CONTRAPARTE k ON k.CONT_ID = cc.CONT_ID
               LEFT JOIN PERSONA p ON p.CONT_ID = k.CONT_ID LEFT JOIN ENTIDAD e ON e.CONT_ID = k.CONT_ID
              WHERE cc.CASO_RADICADO = :r ORDER BY k.CONT_ID', ['r' => $rad]);
        foreach ($filas as &$c) {
            $c['representantes'] = $c['entidadId'] ? $this->db->fetchAllAssociative(
                'SELECT r.REPR_ID AS "id", ' . Sql::nombre('r', 'REPR') . ' AS "nombre", t.TREP_NOMBRE AS "tipo",
                        r.REPR_CELULAR AS "celular", r.REPR_EMAIL AS "email"
                   FROM REPRESENTANTE r JOIN TIPO_REPRESENTANTE t ON t.TREP_ID = r.TREP_ID WHERE r.ENTI_ID = :e',
                ['e' => $c['entidadId']]) : [];
        }
        return $filas;
    }
}
