<?php
namespace App\Controller\Api;

use App\Service\Casos;
use App\Service\Sql;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Estadísticas del consultorio. Filtros: rango de fechas (radicación del caso / registro de la consulta),
 * área del derecho, practicante y asesor asignados.
 */
class EstadisticaController extends ApiBase
{
    public function __construct(private Connection $db) {}

    #[Route('/api/estadisticas', methods: ['GET'])]
    public function __invoke(Request $r): JsonResponse
    {
        $this->exigir('ESTADISTICAS');

        // ---------- Filtros ----------
        $p = [];
        $casos = ["c.CASO_ESTADO <> 'BORRADOR'"];
        $consultas = ['1 = 1'];
        if ($desde = $this->fechaValida($r->query->get('desde'))) {
            $casos[] = 'c.CASO_FECHAREGI >= TO_DATE(:desde, \'YYYY-MM-DD\')';
            $consultas[] = 'k.CONS_FECHAREGI >= TO_DATE(:desde, \'YYYY-MM-DD\')';
            $p['desde'] = $desde;
        }
        if ($hasta = $this->fechaValida($r->query->get('hasta'))) {
            $casos[] = 'c.CASO_FECHAREGI < TO_DATE(:hasta, \'YYYY-MM-DD\') + 1';
            $consultas[] = 'k.CONS_FECHAREGI < TO_DATE(:hasta, \'YYYY-MM-DD\') + 1';
            $p['hasta'] = $hasta;
        }
        if ($area = $r->query->get('area')) {
            $casos[] = 'c.ARDE_ID = :area';
            $consultas[] = 'k.ARDE_ID = :area';
            $p['area'] = $area;
        }
        if ($prac = $r->query->getInt('practicante')) {
            $casos[] = 'x.PRAC_ID = :prac';
            $consultas[] = 'k.PRAC_ID = :prac';
            $p['prac'] = $prac;
        }
        if ($ases = $r->query->getInt('asesor')) {
            $casos[] = 'x.ASES_ID = :ases';
            $consultas[] = '1 = 0';          // las consultas no tienen asesor
            $p['ases'] = $ases;
        }

        // Conjunto base: casos filtrados (con su asignación vigente)
        $base = 'SELECT c.CASO_RADICADO, c.CASO_ESTADO, c.ARDE_ID, c.CASO_FECHAREGI, c.CASO_FECHACIERRE, c.CASO_CONCILIABLE,
                        a.SOLI_ID, x.PRAC_ID, x.ASES_ID
                   FROM CASO c JOIN ACTA_REPARTO_ENTREVISTA a ON a.ACRE_RADICADO = c.ACRE_RADICADO
                   LEFT JOIN ASIGNACION_CASO x ON x.CASO_RADICADO = c.CASO_RADICADO AND x.ASCA_ACTIVA = 1
                  WHERE ' . implode(' AND ', $casos);
        $cons = 'SELECT k.* FROM CONSULTA k WHERE ' . implode(' AND ', $consultas);
        // Solicitantes atendidos en el periodo (casos + consultas)
        $sol = "SELECT DISTINCT s.* FROM SOLICITANTE s WHERE s.SOLI_ID IN (SELECT SOLI_ID FROM ($base)) OR s.SOLI_ID IN (SELECT SOLI_ID FROM ($cons))";

        $q = fn (string $sql) => $this->db->fetchAllAssociative($sql, $p);
        $uno = fn (string $sql) => $this->db->fetchAssociative($sql, $p);
        $grupo = fn (string $sql) => array_map(fn ($f) => ['nombre' => $f['nombre'] ?? 'Sin dato', 'valor' => (int) $f['valor']], $q($sql));

        // ---------- Indicadores ----------
        $k = $uno("SELECT COUNT(*) AS CASOS,
                          SUM(CASE WHEN CASO_ESTADO = 'EN_TRAMITE' THEN 1 ELSE 0 END) AS TRAMITE,
                          SUM(CASE WHEN CASO_ESTADO = 'SUSPENDIDO' THEN 1 ELSE 0 END) AS SUSPENDIDOS,
                          SUM(CASE WHEN CASO_ESTADO = 'CERRADO' THEN 1 ELSE 0 END) AS CERRADOS,
                          SUM(CASE WHEN CASO_ESTADO IN ('REVISION_ASESOR', 'REVISION_DIRECTOR', 'POR_ASIGNAR', 'DEVUELTO') THEN 1 ELSE 0 END) AS REVISION,
                          SUM(CASE WHEN CASO_ESTADO = 'SOLICITUD_CIERRE' THEN 1 ELSE 0 END) AS EN_CIERRE,
                          ROUND(AVG(CASE WHEN CASO_FECHACIERRE IS NOT NULL THEN CAST(CASO_FECHACIERRE AS DATE) - CAST(CASO_FECHAREGI AS DATE) END)) AS DIAS_CIERRE
                     FROM ($base)");
        $kc = $uno("SELECT COUNT(*) AS N FROM ($cons)");
        $ks = $uno("SELECT COUNT(*) AS N FROM ($sol)");
        $kconc = $uno("SELECT COUNT(*) AS N, SUM(CASE WHEN CONC_RESULTADO IN ('ACUERDO_TOTAL', 'ACUERDO_PARCIAL') THEN 1 ELSE 0 END) AS ACUERDOS
                         FROM CONCILIACION WHERE CASO_RADICADO IN (SELECT CASO_RADICADO FROM ($base))");
        $kaud = $uno("SELECT COUNT(*) AS N, SUM(CASE WHEN AUDI_ESTADO = 'PROGRAMADA' AND AUDI_FECHA >= SYSDATE THEN 1 ELSE 0 END) AS PROXIMAS
                        FROM AUDIENCIA WHERE CASO_RADICADO IN (SELECT CASO_RADICADO FROM ($base))");
        $kact = $uno("SELECT COUNT(*) AS N, SUM(CASE WHEN AAPR_ESTADO = 'PENDIENTE' THEN 1 ELSE 0 END) AS PENDIENTES
                        FROM ACTUACION_ADICIONAL_PROCESO WHERE CASO_RADICADO IN (SELECT CASO_RADICADO FROM ($base))");

        $etiquetas = Casos::ETIQUETAS;

        return $this->json([
            'indicadores' => [
                'casos' => (int) $k['CASOS'], 'enTramite' => (int) $k['TRAMITE'], 'suspendidos' => (int) $k['SUSPENDIDOS'], 'cerrados' => (int) $k['CERRADOS'],
                'enRevision' => (int) $k['REVISION'], 'enCierre' => (int) $k['EN_CIERRE'],
                'diasCierre' => $k['DIAS_CIERRE'] !== null ? (int) $k['DIAS_CIERRE'] : null,
                'consultas' => (int) $kc['N'], 'solicitantes' => (int) $ks['N'],
                'conciliaciones' => (int) $kconc['N'], 'acuerdos' => (int) $kconc['ACUERDOS'],
                'audiencias' => (int) $kaud['N'], 'audienciasProximas' => (int) $kaud['PROXIMAS'],
                'actuaciones' => (int) $kact['N'], 'actuacionesPendientes' => (int) $kact['PENDIENTES'],
            ],

            // ---------- Casos ----------
            'casosPorEstado' => array_map(fn ($f) => ['nombre' => $etiquetas[$f['nombre']] ?? $f['nombre'], 'valor' => $f['valor']],
                $grupo("SELECT CASO_ESTADO AS \"nombre\", COUNT(*) AS \"valor\" FROM ($base) GROUP BY CASO_ESTADO ORDER BY 2 DESC")),
            'casosPorArea' => $grupo("SELECT ar.ARDE_NOMBRE AS \"nombre\", COUNT(*) AS \"valor\" FROM ($base) b JOIN AREA_DERECHO ar ON ar.ARDE_ID = b.ARDE_ID GROUP BY ar.ARDE_NOMBRE ORDER BY 2 DESC"),
            'consultasPorArea' => $grupo("SELECT NVL(ar.ARDE_NOMBRE, 'Sin área') AS \"nombre\", COUNT(*) AS \"valor\" FROM ($cons) k LEFT JOIN AREA_DERECHO ar ON ar.ARDE_ID = k.ARDE_ID GROUP BY ar.ARDE_NOMBRE ORDER BY 2 DESC"),
            'porMes' => $this->porMes($base, $cons, $p),
            'tiposProceso' => $grupo('SELECT ' . Sql::tipoProceso('pr', 't') . " AS \"nombre\", COUNT(*) AS \"valor\" FROM PROCESO pr JOIN TIPO_PROCESO t ON t.TIPR_ID = pr.TIPR_ID
                                        WHERE pr.CASO_RADICADO IN (SELECT CASO_RADICADO FROM ($base)) GROUP BY " . Sql::tipoProceso('pr', 't') . ' ORDER BY 2 DESC'),
            'conciliaciones' => $grupo("SELECT CASE CONC_RESULTADO WHEN 'ACUERDO_TOTAL' THEN 'Acuerdo total' WHEN 'ACUERDO_PARCIAL' THEN 'Acuerdo parcial'
                                               WHEN 'SIN_ACUERDO' THEN 'Sin acuerdo' WHEN 'INASISTENCIA_AMBAS' THEN 'No asisten las dos partes' ELSE 'Inasistencia de una parte' END AS \"nombre\", COUNT(*) AS \"valor\"
                                          FROM CONCILIACION WHERE CASO_RADICADO IN (SELECT CASO_RADICADO FROM ($base)) GROUP BY CONC_RESULTADO ORDER BY 2 DESC"),
            'audienciasPorEstado' => $grupo("SELECT INITCAP(LOWER(AUDI_ESTADO)) AS \"nombre\", COUNT(*) AS \"valor\" FROM AUDIENCIA
                                               WHERE CASO_RADICADO IN (SELECT CASO_RADICADO FROM ($base)) GROUP BY AUDI_ESTADO ORDER BY 2 DESC"),

            // ---------- Población atendida ----------
            'sexo' => $grupo("SELECT NVL(sx.SEXO_NOMBRE, 'Sin dato') AS \"nombre\", COUNT(*) AS \"valor\" FROM ($sol) s LEFT JOIN TVM_SEXO sx ON sx.SEXO_ID = s.SEXO_ID GROUP BY sx.SEXO_NOMBRE ORDER BY 2 DESC"),
            'edad' => $grupo("SELECT rango AS \"nombre\", COUNT(*) AS \"valor\" FROM (
                                SELECT CASE WHEN e < 18 THEN '1. Menor de 18' WHEN e <= 25 THEN '2. 18 a 25' WHEN e <= 35 THEN '3. 26 a 35'
                                            WHEN e <= 45 THEN '4. 36 a 45' WHEN e <= 60 THEN '5. 46 a 60' ELSE '6. Más de 60' END AS rango
                                  FROM (SELECT TRUNC(MONTHS_BETWEEN(SYSDATE, SOLI_FECHANACIMIENTO) / 12) AS e FROM ($sol)))
                              GROUP BY rango ORDER BY rango"),
            'estrato' => $grupo("SELECT NVL(cs.COSO_NOMBRE, 'Sin dato') AS \"nombre\", COUNT(*) AS \"valor\" FROM ($sol) s LEFT JOIN TVM_CONDICION_SOCIAL cs ON cs.COSO_ID = s.COSO_ID GROUP BY cs.COSO_NOMBRE, s.COSO_ID ORDER BY s.COSO_ID"),
            'municipios' => $grupo("SELECT NVL(m.MUNI_NOMBRE, 'Sin dato') AS \"nombre\", COUNT(*) AS \"valor\" FROM ($sol) s LEFT JOIN TVM_MUNICIPIO m ON m.MUNI_ID = s.MUNI_ID GROUP BY m.MUNI_NOMBRE ORDER BY 2 DESC FETCH FIRST 10 ROWS ONLY"),
            'nacionalidad' => $grupo("SELECT NVL(CASE WHEN s.PAIS_ID = 'OTR' THEN s.SOLI_PAISOTRO END, NVL(pa.PAIS_NOMBRE, 'Sin dato')) AS \"nombre\", COUNT(*) AS \"valor\"
                                        FROM ($sol) s LEFT JOIN TVM_PAIS pa ON pa.PAIS_ID = s.PAIS_ID GROUP BY NVL(CASE WHEN s.PAIS_ID = 'OTR' THEN s.SOLI_PAISOTRO END, NVL(pa.PAIS_NOMBRE, 'Sin dato')) ORDER BY 2 DESC"),
            'estudios' => $grupo("SELECT NVL(n.NIAC_NOMBRE, 'Sin dato') AS \"nombre\", COUNT(*) AS \"valor\" FROM ($sol) s LEFT JOIN NIVEL_ACADEMICO n ON n.NIAC_ID = s.NIAC_ID GROUP BY n.NIAC_NOMBRE ORDER BY 2 DESC"),
            'ocupacion' => $grupo("SELECT NVL(o.OCUP_NOMBRE, 'Sin dato') AS \"nombre\", COUNT(*) AS \"valor\" FROM ($sol) s LEFT JOIN OCUPACION o ON o.OCUP_ID = s.OCUP_ID GROUP BY o.OCUP_NOMBRE ORDER BY 2 DESC"),
            'vulnerabilidad' => array_values(array_filter([
                ['nombre' => 'Víctima del conflicto armado', 'valor' => (int) $this->db->fetchOne("SELECT COUNT(*) FROM ($sol) WHERE SOLI_VICTIMACONFLICTO = 'SI'", $p)],
                ['nombre' => 'Víctima de violencia de género', 'valor' => (int) $this->db->fetchOne("SELECT COUNT(*) FROM ($sol) WHERE SOLI_VICTIMAVBG = 'SI'", $p)],
                ['nombre' => 'Cabeza de hogar', 'valor' => (int) $this->db->fetchOne("SELECT COUNT(*) FROM ($sol) WHERE SOLI_CABEZAHOGAR = 'SI'", $p)],
                ['nombre' => 'Con discapacidad', 'valor' => (int) $this->db->fetchOne("SELECT COUNT(*) FROM ($sol) s WHERE EXISTS (SELECT 1 FROM SOLICITANTE_DISCAPACIDAD d WHERE d.SOLI_ID = s.SOLI_ID)", $p)],
                ...$grupo("SELECT pb.POBL_NOMBRE AS \"nombre\", COUNT(*) AS \"valor\" FROM ($sol) s JOIN SOLICITANTE_POBLACION sp ON sp.SOLI_ID = s.SOLI_ID
                             JOIN TVM_POBLACION pb ON pb.POBL_ID = sp.POBL_ID WHERE sp.POBL_ID NOT IN ('DIS', 'VCA') GROUP BY pb.POBL_NOMBRE"),
            ], fn ($x) => $x['valor'] > 0)),

            // ---------- Carga de trabajo ----------
            'porPracticante' => $grupo('SELECT ' . Sql::nombre('e', 'UECP') . " AS \"nombre\", COUNT(*) AS \"valor\" FROM ($base) b
                                         JOIN PRACTICANTE pr ON pr.PRAC_ID = b.PRAC_ID JOIN TV_USUARIO_ESTUDIANTE_CON_PRERREGISTRO e ON e.UECP_CODIGOUNI = pr.UECP_CODIGOUNI
                                        GROUP BY " . Sql::nombre('e', 'UECP') . ' ORDER BY 2 DESC FETCH FIRST 12 ROWS ONLY'),
            // Casos activos que lleva cada estudiante en cada área
            'practicanteArea' => $q('SELECT pr.PRAC_ID AS "id", ' . Sql::nombre('e', 'UECP') . " AS \"nombre\", e.UECP_CODIGOUNI AS \"codigo\", ar.ARDE_ID AS \"area\", COUNT(*) AS \"casos\" FROM ($base) b
                                       JOIN PRACTICANTE pr ON pr.PRAC_ID = b.PRAC_ID JOIN TV_USUARIO_ESTUDIANTE_CON_PRERREGISTRO e ON e.UECP_CODIGOUNI = pr.UECP_CODIGOUNI
                                       JOIN AREA_DERECHO ar ON ar.ARDE_ID = b.ARDE_ID WHERE b.CASO_ESTADO <> 'CERRADO'
                                      GROUP BY pr.PRAC_ID, " . Sql::nombre('e', 'UECP') . ', e.UECP_CODIGOUNI, ar.ARDE_ID ORDER BY 2'),
            'porAsesor' => $grupo('SELECT ' . Sql::nombre('u', 'UACP') . " AS \"nombre\", COUNT(*) AS \"valor\" FROM ($base) b
                                    JOIN ASESOR s ON s.ASES_ID = b.ASES_ID JOIN TV_USUARIO_ADMINISTRATIVO_CON_PRERREGISTRO u ON u.UACP_CODIGOUNI = s.UACP_CODIGOUNI
                                   GROUP BY " . Sql::nombre('u', 'UACP') . ' ORDER BY 2 DESC FETCH FIRST 12 ROWS ONLY'),

            // Opciones de los filtros
            'opciones' => [
                'practicantes' => $this->db->fetchAllAssociative('SELECT p.PRAC_ID AS "id", ' . Sql::nombre('e', 'UECP') . ' AS "nombre"
                    FROM PRACTICANTE p JOIN TV_USUARIO_ESTUDIANTE_CON_PRERREGISTRO e ON e.UECP_CODIGOUNI = p.UECP_CODIGOUNI ORDER BY 2'),
                'asesores' => $this->db->fetchAllAssociative('SELECT a.ASES_ID AS "id", ' . Sql::nombre('u', 'UACP') . ' AS "nombre"
                    FROM ASESOR a JOIN TV_USUARIO_ADMINISTRATIVO_CON_PRERREGISTRO u ON u.UACP_CODIGOUNI = a.UACP_CODIGOUNI ORDER BY 2'),
            ],
        ]);
    }

    /** Casos radicados y consultas por mes (últimos 12 meses del rango) */
    private function porMes(string $base, string $cons, array $p): array
    {
        $casos = $this->db->fetchAllKeyValue("SELECT TO_CHAR(CASO_FECHAREGI, 'YYYY-MM'), COUNT(*) FROM ($base) GROUP BY TO_CHAR(CASO_FECHAREGI, 'YYYY-MM')", $p);
        $consultas = $this->db->fetchAllKeyValue("SELECT TO_CHAR(CONS_FECHAREGI, 'YYYY-MM'), COUNT(*) FROM ($cons) GROUP BY TO_CHAR(CONS_FECHAREGI, 'YYYY-MM')", $p);
        $meses = array_unique(array_merge(array_keys($casos), array_keys($consultas)));
        sort($meses);
        if (!$meses) return [];
        // Se completan los meses sin registros para que la línea no salte
        $inicio = new \DateTimeImmutable(reset($meses) . '-01');
        $fin = new \DateTimeImmutable(end($meses) . '-01');
        if ($inicio < $fin->modify('-11 months')) $inicio = $fin->modify('-11 months');
        $serie = [];
        for ($m = $inicio; $m <= $fin; $m = $m->modify('+1 month')) {
            $k = $m->format('Y-m');
            $serie[] = ['mes' => $k, 'casos' => (int) ($casos[$k] ?? 0), 'consultas' => (int) ($consultas[$k] ?? 0)];
        }
        return $serie;
    }

    private function fechaValida(mixed $v): ?string
    {
        return is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
    }
}
