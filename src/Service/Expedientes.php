<?php
namespace App\Service;

use Doctrine\DBAL\Connection;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Arma los datos de los documentos del expediente (entrevista, control de actuaciones, cierre, transferencia).
 */
final class Expedientes
{
    public function __construct(private Connection $db, private Casos $casos) {}

    private static function d(?string $fecha, string $formato = 'd/m/Y'): string
    {
        return $fecha ? (new \DateTimeImmutable($fecha))->format($formato) : '';
    }

    public function entrevista(string $rad): array
    {
        $a = $this->db->fetchAssociative(
            'SELECT a.*, c.*, ar.ARDE_NOMBRE AS AREA_NOMBRE, ' . Sql::nombre('pe', 'UECP') . ' AS PRAC_NOMBRE,
                    pe.UECP_CODIGOUNI AS PRAC_CODIGO, pe.UECP_SEMESTRECURS AS PRAC_SEMESTRE, pe.UECP_NRODI AS PRAC_DOC
               FROM ACTA_REPARTO_ENTREVISTA a JOIN CASO c ON c.ACRE_RADICADO = a.ACRE_RADICADO
               JOIN AREA_DERECHO ar ON ar.ARDE_ID = a.ARDE_ID ' . Sql::joinPracticante('a.PRAC_ID', 'pe') . '
              WHERE c.CASO_RADICADO = :r', ['r' => $rad]) ?: throw new NotFoundHttpException('Entrevista no encontrada.');

        $s = $this->db->fetchAssociative(
            'SELECT s.*, ' . Sql::nombre('s', 'SOLI') . ' AS NOMBRE, t.TIDO_NOMBRE, pa.PAIS_NOMBRE, m.MUNI_NOMBRE, ec.ESCI_NOMBRE, sx.SEXO_NOMBRE,
                    ig.IDGE_NOMBRE, os.ORSE_NOMBRE, ge.GRET_NOMBRE, cs.COSO_NOMBRE, oc.OCUP_NOMBRE, na.NIAC_NOMBRE
               FROM SOLICITANTE s JOIN TVM_TIPO_DOCUMENTO t ON t.TIDO_ID = s.TIDO_ID
               LEFT JOIN TVM_PAIS pa ON pa.PAIS_ID = s.PAIS_ID LEFT JOIN TVM_MUNICIPIO m ON m.MUNI_ID = s.MUNI_ID
               LEFT JOIN TVM_ESTADO_CIVIL ec ON ec.ESCI_ID = s.ESCI_ID LEFT JOIN TVM_SEXO sx ON sx.SEXO_ID = s.SEXO_ID
               LEFT JOIN TVM_IDENTIDAD_GENERO ig ON ig.IDGE_ID = s.IDGE_ID LEFT JOIN TVM_ORIENTACION_SEXUAL os ON os.ORSE_ID = s.ORSE_ID
               LEFT JOIN TVM_GRUPO_ETNICO ge ON ge.GRET_ID = s.GRET_ID LEFT JOIN TVM_CONDICION_SOCIAL cs ON cs.COSO_ID = s.COSO_ID
               LEFT JOIN OCUPACION oc ON oc.OCUP_ID = s.OCUP_ID LEFT JOIN NIVEL_ACADEMICO na ON na.NIAC_ID = s.NIAC_ID
              WHERE s.SOLI_ID = :s', ['s' => $a['SOLI_ID']]);
        $s['DISCAPACIDADES'] = $this->db->fetchFirstColumn('SELECT DISC_ID FROM SOLICITANTE_DISCAPACIDAD WHERE SOLI_ID = :s', ['s' => $a['SOLI_ID']]);
        $s['POBLACIONES'] = $this->db->fetchFirstColumn('SELECT POBL_ID FROM SOLICITANTE_POBLACION WHERE SOLI_ID = :s', ['s' => $a['SOLI_ID']]);
        $s['EDAD'] = $s['SOLI_FECHANACIMIENTO'] ? (new \DateTimeImmutable($s['SOLI_FECHANACIMIENTO']))->diff(new \DateTimeImmutable())->y : null;

        $vbg = $this->db->fetchAssociative('SELECT * FROM ENTREVISTA_VBG WHERE ACRE_RADICADO = :a', ['a' => $a['ACRE_RADICADO']]) ?: [];

        $asesor = $this->db->fetchAssociative(
            'SELECT x.AASA_FIRMA AS FIRMA, x.AASA_FECHA AS FECHA, ' . Sql::nombre('ae', 'UACP') . ' AS NOMBRE
               FROM APROBACION_ASESOR_ACTA x ' . Sql::joinAdministrativo('ASESOR', 'ASES_ID', 'x.ASES_ID', 'ae') . "
              WHERE x.ACRE_RADICADO = :a AND x.AASA_VOBO = 'SI' ORDER BY x.AASA_FECHA DESC FETCH FIRST 1 ROWS ONLY",
            ['a' => $a['ACRE_RADICADO']]) ?: null;
        $director = $this->db->fetchAssociative(
            'SELECT x.APCA_FIRMA AS FIRMA, x.APCA_FECHA AS FECHA, ' . Sql::nombre('ce', 'UACP') . ' AS NOMBRE
               FROM APROBACION_COORDINADOR_ACTA x ' . Sql::joinAdministrativo('COORDINADOR', 'COOR_ID', 'x.COOR_ID', 'ce') . "
              WHERE x.ACRE_RADICADO = :a AND x.APCA_VOBO = 'SI' ORDER BY x.APCA_FECHA DESC FETCH FIRST 1 ROWS ONLY",
            ['a' => $a['ACRE_RADICADO']]) ?: null;

        $fecha = new \DateTimeImmutable($a['ACRE_FECHAREGI']);
        return [
            'radicado' => $rad,
            'fecha' => $fecha,
            'fechaTexto' => self::fechaLarga($fecha),
            'acta' => $a,
            's' => $s,
            'vbg' => $vbg,
            'contrapartes' => $this->casos->contrapartes($rad),
            'pruebas' => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $a['ACRE_PRUEBAS'])))),
            'firmaSolicitante' => Firmas::aDataUri($a['ACRE_FIRMASOLICITANTE']),
            'firmaPracticante' => Firmas::aDataUri($a['ACRE_FIRMAPRACTICANTE']),
            'asesor' => $asesor ? ['nombre' => $asesor['NOMBRE'], 'firma' => Firmas::aDataUri($asesor['FIRMA'])] : null,
            'director' => $director ? ['nombre' => $director['NOMBRE'], 'firma' => Firmas::aDataUri($director['FIRMA'])] : null,
        ];
    }

    /** Encabezado común del control de actuaciones y del cierre */
    public function encabezadoCaso(string $rad): array
    {
        $info = $this->db->fetchAssociative(
            'SELECT ' . Sql::nombre('s', 'SOLI') . ' AS USUARIO, s.SOLI_NRODI AS DOCUMENTO, ar.ARDE_NOMBRE AS AREA,
                    ' . Sql::nombre('pe', 'UECP') . ' AS PRACTICANTE, ' . Sql::nombre('ae', 'UACP') . ' AS ASESOR
               FROM CASO c JOIN ACTA_REPARTO_ENTREVISTA a ON a.ACRE_RADICADO = c.ACRE_RADICADO
               JOIN SOLICITANTE s ON s.SOLI_ID = a.SOLI_ID JOIN AREA_DERECHO ar ON ar.ARDE_ID = c.ARDE_ID
               LEFT JOIN ASIGNACION_CASO x ON x.CASO_RADICADO = c.CASO_RADICADO AND x.ASCA_ACTIVA = 1
               ' . Sql::joinPracticante('x.PRAC_ID', 'pe') . ' ' . Sql::joinAdministrativo('ASESOR', 'ASES_ID', 'x.ASES_ID', 'ae') . '
              WHERE c.CASO_RADICADO = :r', ['r' => $rad]) ?: throw new NotFoundHttpException('Caso no encontrado.');
        $procesos = $this->db->fetchAllAssociative(
            'SELECT p.PROC_RADICADO, ' . Sql::tipoProceso('p', 't') . ' AS TIPR_DESCRIPCION, ' . Sql::despacho('p', 'd') . ' AS DEJU_NOMBRE FROM PROCESO p
               JOIN TIPO_PROCESO t ON t.TIPR_ID = p.TIPR_ID LEFT JOIN DESPACHO_JUDICIAL d ON d.DEJU_ID = p.DEJU_ID
              WHERE p.CASO_RADICADO = :r ORDER BY p.PROC_FECHAINICIO', ['r' => $rad]);
        $contrapartes = array_column($this->casos->contrapartes($rad), 'nombre');
        return [
            'radicado' => $rad,
            'tipoProceso' => implode(' / ', array_column($procesos, 'TIPR_DESCRIPCION')) ?: 'N/A',
            'radicadoProceso' => implode(' / ', array_filter(array_column($procesos, 'PROC_RADICADO'))) ?: 'N/A',
            'despacho' => implode(' / ', array_unique(array_column($procesos, 'DEJU_NOMBRE'))) ?: 'N/A',
            'usuario' => $info['USUARIO'], 'documento' => $info['DOCUMENTO'], 'area' => $info['AREA'],
            'practicante' => $info['PRACTICANTE'], 'asesor' => $info['ASESOR'],
            'contraparte' => implode(', ', $contrapartes) ?: 'N/A',
        ];
    }

    public function actuaciones(string $rad): array
    {
        $filas = $this->db->fetchAllAssociative(
            'SELECT x.AAPR_FECHA AS FECHA, x.AAPR_DESCRIPCION AS ACTUACION, x.AAPR_ESTADO AS ESTADO, ap.AAAP_OBSERVACIONES AS CONCEPTO,
                    ap.AAAP_VOBO AS VOBO, ap.AAAP_FIRMA AS FIRMA, ' . Sql::nombre('ae', 'UACP') . ' AS ASESOR
               FROM ACTUACION_ADICIONAL_PROCESO x
               LEFT JOIN APROBACION_ASESOR_AAPR ap ON ap.AAAP_ID = (SELECT MAX(z.AAAP_ID) FROM APROBACION_ASESOR_AAPR z WHERE z.AAPR_ID = x.AAPR_ID)
               ' . Sql::joinAdministrativo('ASESOR', 'ASES_ID', 'ap.ASES_ID', 'ae') . '
              WHERE x.CASO_RADICADO = :r ORDER BY x.AAPR_FECHA, x.AAPR_ID', ['r' => $rad]);
        return $this->encabezadoCaso($rad) + ['filas' => array_map(fn ($f) => [
            'fecha' => self::d($f['FECHA']), 'actuacion' => $f['ACTUACION'], 'concepto' => $f['CONCEPTO'] ?? '',
            'estado' => $f['ESTADO'], 'asesor' => $f['ASESOR'], 'firma' => Firmas::aDataUri($f['FIRMA']),
        ], $filas)];
    }

    public function cierre(int $id): array
    {
        $c = $this->db->fetchAssociative('SELECT * FROM CIERRE_CASO WHERE CICA_ID = :i', ['i' => $id])
            ?: throw new NotFoundHttpException('Solicitud de cierre no encontrada.');
        $asesor = $this->db->fetchAssociative(
            'SELECT x.AACC_FIRMA AS FIRMA, x.AACC_VOBO AS VOBO, ' . Sql::nombre('ae', 'UACP') . ' AS NOMBRE FROM APROBACION_ASESOR_CIERRE_CASO x
             ' . Sql::joinAdministrativo('ASESOR', 'ASES_ID', 'x.ASES_ID', 'ae') . " WHERE x.CICA_ID = :i AND x.AACC_VOBO = 'SI'
             ORDER BY x.AACC_ID DESC FETCH FIRST 1 ROWS ONLY", ['i' => $id]) ?: null;
        $director = $this->db->fetchAssociative(
            'SELECT x.APCC_FIRMA AS FIRMA, ' . Sql::nombre('ce', 'UACP') . ' AS NOMBRE FROM APROBACION_COORDINADOR_CASO x
             ' . Sql::joinAdministrativo('COORDINADOR', 'COOR_ID', 'x.COOR_ID', 'ce') . " WHERE x.CICA_ID = :i AND x.APCC_VOBO = 'SI'
             ORDER BY x.APCC_ID DESC FETCH FIRST 1 ROWS ONLY", ['i' => $id]) ?: null;
        $directorNombre = $director['NOMBRE'] ?? $this->db->fetchOne(
            'SELECT ' . Sql::nombre('ce', 'UACP') . ' FROM COORDINADOR cr JOIN TV_USUARIO_ADMINISTRATIVO_CON_PRERREGISTRO ce ON ce.UACP_CODIGOUNI = cr.UACP_CODIGOUNI
              WHERE cr.COOR_ACTIVO = 1 AND ce.ACCE_ID = \'COO\' FETCH FIRST 1 ROWS ONLY');
        $prac = $this->db->fetchOne('SELECT ' . Sql::nombre('pe', 'UECP') . ' FROM PRACTICANTE pep JOIN TV_USUARIO_ESTUDIANTE_CON_PRERREGISTRO pe ON pe.UECP_CODIGOUNI = pep.UECP_CODIGOUNI WHERE pep.PRAC_ID = :p', ['p' => $c['PRAC_ID']]);

        return $this->encabezadoCaso($c['CASO_RADICADO']) + [
            'cierre' => $c,
            'fecha' => self::d($c['CICA_FECHA']),
            'fechaAviso' => self::d($c['CICA_FECHAAVISO']),
            'fechaDevolucion' => self::d($c['CICA_FECHADEVOLUCION']),
            'documentosDevueltos' => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $c['CICA_DOCSDEVUELTOS'])))),
            'practicanteCierre' => $prac,
            'firmaUsuario' => Firmas::aDataUri($c['CICA_FIRMAUSUARIO']),
            'asesorCierre' => $asesor ? ['nombre' => $asesor['NOMBRE'], 'firma' => Firmas::aDataUri($asesor['FIRMA'])] : null,
            'director' => ['nombre' => $directorNombre, 'firma' => $director ? Firmas::aDataUri($director['FIRMA']) : null],
        ];
    }

    public function transferencia(int $id): array
    {
        $t = $this->db->fetchAssociative(
            'SELECT t.*, ' . Sql::tipoTransferencia('t') . ' AS TIPO_TEXTO, ' . Sql::nombre('o', 'UECP') . ' AS ORIGEN, o.UECP_CODIGOUNI AS ORIGEN_COD, ' . Sql::nombre('d', 'UECP') . ' AS DESTINO,
                    d.UECP_CODIGOUNI AS DESTINO_COD, ' . Sql::nombre('ce', 'UACP') . ' AS DIRECTOR
               FROM ACTA_TRANSFERENCIA_CASO t ' . Sql::joinPracticante('t.PRAC_IDORIGEN', 'o') . ' ' . Sql::joinPracticante('t.PRAC_IDDESTINO', 'd') . '
               ' . Sql::joinAdministrativo('COORDINADOR', 'COOR_ID', 't.COOR_ID', 'ce') . ' WHERE t.ACTC_ID = :i', ['i' => $id])
            ?: throw new NotFoundHttpException('Acta de transferencia no encontrada.');
        $resumen = $this->db->fetchAssociative(
            "SELECT (SELECT COUNT(*) FROM ACTUACION_ADICIONAL_PROCESO WHERE CASO_RADICADO = :r) AS ACTUACIONES,
                    (SELECT COUNT(*) FROM AUDIENCIA WHERE CASO_RADICADO = :r AND AUDI_ESTADO = 'PROGRAMADA') AS AUDIENCIAS,
                    (SELECT COUNT(*) FROM ANEXO WHERE CASO_RADICADO = :r AND ANEX_ELIMINADO = 0) AS ANEXOS FROM DUAL", ['r' => $t['CASO_RADICADO']]);
        $fecha = new \DateTimeImmutable($t['ACTC_FECHA']);
        return $this->encabezadoCaso($t['CASO_RADICADO']) + ['t' => $t, 'fecha' => self::d($t['ACTC_FECHA']), 'fechaTexto' => self::fechaLarga($fecha), 'resumen' => $resumen];
    }

    public static function fechaLarga(\DateTimeInterface $f): string
    {
        $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
        return $f->format('j') . ' de ' . $meses[(int) $f->format('n') - 1] . ' de ' . $f->format('Y');
    }
}
