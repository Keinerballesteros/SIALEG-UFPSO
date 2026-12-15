<?php
namespace App\Service;

use Doctrine\DBAL\Connection;

/**
 * Avisos de audiencias: al programarlas y recordatorios automáticos 3 días y 1 día antes.
 */
final class Audiencias
{
    public function __construct(private Connection $db, private Notificador $notificador) {}

    private function datos(int $id): ?array
    {
        return $this->db->fetchAssociative(
            'SELECT a.AUDI_ID, a.AUDI_FECHA, a.AUDI_LUGAR, a.CASO_RADICADO, ' . Sql::tipoAudiencia('a', 't') . ' AS TIAU_DESCRIPCION, x.PRAC_ID, x.ASES_ID,
                    s.SOLI_EMAIL, ' . Sql::nombre('s', 'SOLI') . ' AS SOLICITANTE, ac.ACRE_AUTCOMUNICACION
               FROM AUDIENCIA a JOIN TIPO_AUDIENCIA t ON t.TIAU_ID = a.TIAU_ID
               JOIN CASO c ON c.CASO_RADICADO = a.CASO_RADICADO JOIN ACTA_REPARTO_ENTREVISTA ac ON ac.ACRE_RADICADO = c.ACRE_RADICADO
               JOIN SOLICITANTE s ON s.SOLI_ID = ac.SOLI_ID
               LEFT JOIN ASIGNACION_CASO x ON x.CASO_RADICADO = a.CASO_RADICADO AND x.ASCA_ACTIVA = 1
              WHERE a.AUDI_ID = :i', ['i' => $id]) ?: null;
    }

    private static function cuando(string $fecha): string
    {
        $f = new \DateTimeImmutable($fecha);
        return Expedientes::fechaLarga($f) . ' a las ' . $f->format('h:i a');
    }

    public function notificarProgramacion(int $id, string $titulo): void
    {
        $a = $this->datos($id);
        if (!$a) return;
        $msg = "{$a['TIAU_DESCRIPCION']} del caso {$a['CASO_RADICADO']}: " . self::cuando($a['AUDI_FECHA'])
            . ($a['AUDI_LUGAR'] ? ". Lugar: {$a['AUDI_LUGAR']}" : '') . '.';
        $url = "/casos/{$a['CASO_RADICADO']}?tab=audiencias";
        $this->notificador->notificar(array_filter([
            $this->notificador->codigoPracticante((int) $a['PRAC_ID']),
            $this->notificador->codigoAsesor((int) $a['ASES_ID']),
        ]), $titulo, $msg, $url);
        $this->notificador->notificar($this->notificador->coordinadores(), $titulo, $msg, $url, false);
        if ($a['ACRE_AUTCOMUNICACION'] === 'SI') {
            $this->notificador->correoExterno($a['SOLI_EMAIL'], $a['SOLICITANTE'], $titulo,
                "$msg\nPor favor asista puntualmente. Ante cualquier novedad comuníquese con el Consultorio Jurídico de la UFPSO.");
        }
    }

    /** @return int cantidad de recordatorios enviados */
    public function enviarRecordatorios(): int
    {
        $enviados = 0;
        foreach ([['AUDI_RECORDATORIO3D', 3, 'en 3 días'], ['AUDI_RECORDATORIO1D', 1, 'mañana']] as [$col, $dias, $texto]) {
            $ids = $this->db->fetchFirstColumn(
                "SELECT AUDI_ID FROM AUDIENCIA WHERE AUDI_ESTADO = 'PROGRAMADA' AND $col = 0
                    AND AUDI_FECHA > SYSDATE AND AUDI_FECHA <= SYSDATE + :d", ['d' => $dias]);
            foreach ($ids as $id) {
                $this->db->executeStatement("UPDATE AUDIENCIA SET $col = 1" . ($dias === 1 ? ', AUDI_RECORDATORIO3D = 1' : '') . ' WHERE AUDI_ID = :i', ['i' => $id]);
                $a = $this->datos((int) $id);
                $cuando = (new \DateTimeImmutable($a['AUDI_FECHA']))->format('Y-m-d') === (new \DateTimeImmutable('today'))->format('Y-m-d') ? 'hoy' : $texto;
                $this->notificarProgramacionRecordatorio($a, "Recordatorio: audiencia $cuando");
                $enviados++;
            }
        }
        return $enviados;
    }

    private function notificarProgramacionRecordatorio(array $a, string $titulo): void
    {
        $msg = "Tienes {$a['TIAU_DESCRIPCION']} del caso {$a['CASO_RADICADO']} el " . self::cuando($a['AUDI_FECHA'])
            . ($a['AUDI_LUGAR'] ? ". Lugar: {$a['AUDI_LUGAR']}" : '') . '. Después de la audiencia registra el resultado y adjunta el acta.';
        $url = "/casos/{$a['CASO_RADICADO']}?tab=audiencias";
        $this->notificador->notificar(array_filter([
            $this->notificador->codigoPracticante((int) $a['PRAC_ID']),
            $this->notificador->codigoAsesor((int) $a['ASES_ID']),
        ]), $titulo, $msg, $url);
        if ($a['ACRE_AUTCOMUNICACION'] === 'SI') {
            $this->notificador->correoExterno($a['SOLI_EMAIL'], $a['SOLICITANTE'], $titulo,
                "Le recordamos su {$a['TIAU_DESCRIPCION']} el " . self::cuando($a['AUDI_FECHA']) . ($a['AUDI_LUGAR'] ? " en {$a['AUDI_LUGAR']}" : '') . '.');
        }
    }
}
