<?php
namespace App\Service;

use Doctrine\DBAL\Connection;

/**
 * Alertas del asesor al practicante: exigen una actuación o un proceso dentro del plazo que el asesor decida.
 * Se cumplen solas cuando el practicante registra lo que se le pidió. Si el plazo supera 30 días, el caso queda suspendido hasta entonces.
 */
final class Alertas
{
    public const DIAS_MAXIMO = 365;
    /** Con un plazo mayor, el caso pasa a suspendido */
    public const DIAS_SUSPENSION = 30;
    public const TIPOS = ['ACTUACION' => 'una nueva actuación', 'PROCESO' => 'un proceso judicial', 'CUALQUIERA' => 'una nueva actuación o proceso'];

    public function __construct(private Connection $db, private Notificador $notificador) {}

    /** @param string $registrado ACTUACION | PROCESO */
    public function cumplir(string $rad, string $registrado): void
    {
        $activas = $this->db->fetchAllAssociative(
            "SELECT ALCA_ID, ASES_ID FROM ALERTA_CASO WHERE CASO_RADICADO = :r AND ALCA_ESTADO = 'ACTIVA' AND ALCA_TIPO IN (:t, 'CUALQUIERA')", ['r' => $rad, 't' => $registrado]);
        foreach ($activas as $a) {
            $this->db->executeStatement("UPDATE ALERTA_CASO SET ALCA_ESTADO = 'CUMPLIDA', ALCA_FECHAFIN = SYSTIMESTAMP WHERE ALCA_ID = :i", ['i' => $a['ALCA_ID']]);
            $this->notificador->notificar($this->notificador->codigoAsesor((int) $a['ASES_ID']), 'Alerta cumplida',
                "El abogado practicante del caso $rad registró lo que le solicitaste.", "/casos/$rad?tab=alertas", false);
        }
        if ($activas) $this->actualizarEstado($rad);
    }

    /** Suspende o reactiva el caso según sus alertas. @return string|null el nuevo estado, si cambió */
    public function actualizarEstado(string $rad): ?string
    {
        $largas = (int) $this->db->fetchOne("SELECT COUNT(*) FROM ALERTA_CASO WHERE CASO_RADICADO = :r AND ALCA_ESTADO = 'ACTIVA' AND ALCA_DIAS > :d", ['r' => $rad, 'd' => self::DIAS_SUSPENSION]);
        [$de, $a] = $largas ? [Casos::EN_TRAMITE, Casos::SUSPENDIDO] : [Casos::SUSPENDIDO, Casos::EN_TRAMITE];
        $n = $this->db->executeStatement('UPDATE CASO SET CASO_ESTADO = :a WHERE CASO_RADICADO = :r AND CASO_ESTADO = :de', ['a' => $a, 'r' => $rad, 'de' => $de]);
        return $n ? $a : null;
    }

    /** Recordatorio 3 días antes y aviso al vencer. Lo ejecuta el servicio scheduler. @return int avisos enviados */
    public function enviarRecordatorios(): int
    {
        $n = 0;
        $base = "SELECT a.ALCA_ID, a.CASO_RADICADO, a.ALCA_TIPO, a.ALCA_MENSAJE, a.ALCA_FECHALIMITE, a.ASES_ID, s.PRAC_ID FROM ALERTA_CASO a
                   JOIN CASO c ON c.CASO_RADICADO = a.CASO_RADICADO AND c.CASO_ESTADO IN ('EN_TRAMITE', 'SUSPENDIDO')
                   LEFT JOIN ASIGNACION_CASO s ON s.CASO_RADICADO = a.CASO_RADICADO AND s.ASCA_ACTIVA = 1 WHERE a.ALCA_ESTADO = 'ACTIVA'";
        foreach ($this->db->fetchAllAssociative("$base AND a.ALCA_AVISOVENCIDA = 0 AND a.ALCA_FECHALIMITE < TRUNC(SYSDATE)") as $a) {
            $this->db->executeStatement('UPDATE ALERTA_CASO SET ALCA_AVISOVENCIDA = 1, ALCA_RECORDATORIO = 1 WHERE ALCA_ID = :i', ['i' => $a['ALCA_ID']]);
            $msg = "Venció el plazo para presentar " . self::TIPOS[$a['ALCA_TIPO']] . " en el caso {$a['CASO_RADICADO']}: " . mb_substr($a['ALCA_MENSAJE'], 0, 500);
            $this->notificador->notificar(array_filter([$this->notificador->codigoPracticante((int) $a['PRAC_ID']), $this->notificador->codigoAsesor((int) $a['ASES_ID'])]),
                'Plazo vencido', $msg, "/casos/{$a['CASO_RADICADO']}?tab=alertas");
            $n++;
        }
        foreach ($this->db->fetchAllAssociative("$base AND a.ALCA_RECORDATORIO = 0 AND a.ALCA_FECHALIMITE BETWEEN TRUNC(SYSDATE) AND TRUNC(SYSDATE) + 3") as $a) {
            $this->db->executeStatement('UPDATE ALERTA_CASO SET ALCA_RECORDATORIO = 1 WHERE ALCA_ID = :i', ['i' => $a['ALCA_ID']]);
            $this->notificador->notificar($this->notificador->codigoPracticante((int) $a['PRAC_ID']) ?? [], 'Tu plazo está por vencer',
                'Tienes hasta el ' . Expedientes::fechaLarga(new \DateTimeImmutable($a['ALCA_FECHALIMITE'])) . ' para presentar ' . self::TIPOS[$a['ALCA_TIPO']] . " en el caso {$a['CASO_RADICADO']}.",
                "/casos/{$a['CASO_RADICADO']}?tab=alertas");
            $n++;
        }
        return $n;
    }
}
