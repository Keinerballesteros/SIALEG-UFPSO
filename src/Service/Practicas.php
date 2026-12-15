<?php
namespace App\Service;

use Doctrine\DBAL\Connection;

/**
 * Vigencia de la práctica: cada estudiante se registra con su fecha de salida (PRAC_FECHAFIN).
 * Al día siguiente de esa fecha su usuario queda inactivo sin que nadie tenga que hacerlo.
 */
final class Practicas
{
    /** Plazo máximo para la fecha de salida, contado desde hoy */
    public const MESES_MAXIMO = 24;

    public function __construct(private Connection $db, private Notificador $notificador) {}

    /** Valida la fecha de salida: hoy o después y dentro del plazo máximo */
    public static function validarSalida(\DateTimeImmutable $salida): void
    {
        $hoy = new \DateTimeImmutable('today');
        if ($salida < $hoy) Entrada::error('La fecha de salida debe ser hoy o una fecha posterior.');
        if ($salida > $hoy->modify('+' . self::MESES_MAXIMO . ' months')) Entrada::error('La fecha de salida no puede superar ' . self::MESES_MAXIMO . ' meses desde hoy.');
    }

    /** Lo ejecuta el servicio scheduler. @return int estudiantes inactivados */
    public function inactivarVencidos(): int
    {
        $vencidos = $this->db->fetchAllAssociative(
            'SELECT p.PRAC_ID, p.UECP_CODIGOUNI, ' . Sql::nombre('e', 'UECP') . " AS NOMBRE,
                    (SELECT COUNT(*) FROM ASIGNACION_CASO x JOIN CASO c ON c.CASO_RADICADO = x.CASO_RADICADO
                      WHERE x.PRAC_ID = p.PRAC_ID AND x.ASCA_ACTIVA = 1 AND c.CASO_ESTADO <> 'CERRADO') AS CASOS
               FROM PRACTICANTE p JOIN TV_USUARIO_ESTUDIANTE_CON_PRERREGISTRO e ON e.UECP_CODIGOUNI = p.UECP_CODIGOUNI
              WHERE p.PRAC_ACTIVO = 1 AND p.PRAC_FECHAFIN < TRUNC(SYSDATE)");
        foreach ($vencidos as $v) {
            $this->db->executeStatement('UPDATE PRACTICANTE SET PRAC_ACTIVO = 0 WHERE PRAC_ID = :p AND PRAC_ACTIVO = 1', ['p' => $v['PRAC_ID']]);
            $this->notificador->notificar($v['UECP_CODIGOUNI'], 'Terminó tu periodo en el consultorio',
                'Tu usuario quedó inactivo porque llegó la fecha de salida registrada. Si debes continuar, comunícate con la dirección del consultorio.', null, false);
            if ((int) $v['CASOS'] > 0) {
                $this->notificador->notificar($this->notificador->coordinadores(), 'Abogado(a) practicante inactivado(a)',
                    "{$v['NOMBRE']} quedó inactivo(a) al llegar su fecha de salida y tiene {$v['CASOS']} caso(s) en trámite: transfiérelos desde el módulo Casos.", '/casos');
            }
        }
        return count($vencidos);
    }
}
