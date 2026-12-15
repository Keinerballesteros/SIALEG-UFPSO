<?php
namespace App\Service;

/**
 * Fragmentos SQL reutilizables (Oracle).
 */
final class Sql
{
    /** Nombre completo sin espacios dobles. $p = prefijo de columnas (UECP, UACP, SOLI, PERS, REPR) */
    public static function nombre(string $alias, string $p): string
    {
        return "REGEXP_REPLACE(TRIM($alias.{$p}_NOMBRE1 || ' ' || $alias.{$p}_NOMBRE2 || ' ' || $alias.{$p}_APELLIDO1 || ' ' || $alias.{$p}_APELLIDO2), ' +', ' ')";
    }

    /** Tipo de proceso: si es «Otro» se muestra lo que escribió el practicante ($p = PROCESO, $t = TIPO_PROCESO) */
    public static function tipoProceso(string $p, string $t): string
    {
        return "CASE WHEN $p.TIPR_ID = 'OTR' AND $p.PROC_TIPOOTRO IS NOT NULL THEN 'Otro: ' || $p.PROC_TIPOOTRO ELSE $t.TIPR_DESCRIPCION END";
    }

    /** Despacho judicial del catálogo o escrito a mano (opción «Otro»). Requiere LEFT JOIN a DESPACHO_JUDICIAL */
    public static function despacho(string $p, string $d): string
    {
        return "NVL($d.DEJU_NOMBRE, $p.PROC_DESPACHOOTRO)";
    }

    /** Tipo de audiencia: si es «Otra» se muestra lo que se escribió ($a = AUDIENCIA, $t = TIPO_AUDIENCIA) */
    public static function tipoAudiencia(string $a, string $t): string
    {
        return "CASE WHEN $a.TIAU_ID = 'OTR' AND $a.AUDI_TIPOOTRO IS NOT NULL THEN $a.AUDI_TIPOOTRO ELSE $t.TIAU_DESCRIPCION END";
    }

    /** Cómo se nombra un proceso: su radicado o, si aún no lo tiene, «Proceso sin radicado #id» */
    public static function proceso(string $p): string
    {
        return "NVL($p.PROC_RADICADO, CASE WHEN $p.PROC_ID IS NULL THEN NULL ELSE 'sin radicado (#' || $p.PROC_ID || ')' END)";
    }

    /** Tipo de transferencia en texto ($t = ACTA_TRANSFERENCIA_CASO) */
    public static function tipoTransferencia(string $t): string
    {
        return "CASE $t.ACTC_TIPO WHEN 'SUSTITUCION' THEN 'Sustitución' WHEN 'REASIGNACION' THEN 'Reasignación' WHEN 'OTRO' THEN 'Otro: ' || $t.ACTC_TIPOOTRO END";
    }

    /** JOINs para obtener el nombre del practicante (alias $a) a partir de una columna PRAC_ID */
    public static function joinPracticante(string $col, string $a): string
    {
        return "LEFT JOIN PRACTICANTE {$a}p ON {$a}p.PRAC_ID = $col
                LEFT JOIN TV_USUARIO_ESTUDIANTE_CON_PRERREGISTRO {$a} ON {$a}.UECP_CODIGOUNI = {$a}p.UECP_CODIGOUNI";
    }

    /** JOINs para obtener el nombre de un administrativo (asesor o coordinador) */
    public static function joinAdministrativo(string $tabla, string $idCol, string $col, string $a): string
    {
        return "LEFT JOIN $tabla {$a}r ON {$a}r.$idCol = $col
                LEFT JOIN TV_USUARIO_ADMINISTRATIVO_CON_PRERREGISTRO {$a} ON {$a}.UACP_CODIGOUNI = {$a}r.UACP_CODIGOUNI";
    }
}
