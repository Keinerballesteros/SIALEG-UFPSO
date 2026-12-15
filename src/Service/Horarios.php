<?php
namespace App\Service;

use Doctrine\DBAL\Connection;

/**
 * Horario de los practicantes. La directora abre los turnos (día, hora de inicio y fin, cupo) y la inscripción;
 * cada estudiante escoge un solo turno por semana mientras haya cupo. Las franjas se entregan como «dia-HH:MM-HH:MM» (1 = lunes).
 */
final class Horarios
{
    public const DIAS = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes'];
    public const CUPO_DEFECTO = 8;
    private const DESDE = '06:00';
    private const HASTA = '22:00';

    public function __construct(private Connection $db) {}

    // ---------- inscripción ----------

    public function abierto(): bool
    {
        return $this->db->fetchOne("SELECT CONF_VALOR FROM CONFIGURACION WHERE CONF_CLAVE = 'HORARIO_ABIERTO'") === '1';
    }

    public function abrir(bool $abierto): void
    {
        $n = $this->db->executeStatement("UPDATE CONFIGURACION SET CONF_VALOR = :v WHERE CONF_CLAVE = 'HORARIO_ABIERTO'", ['v' => $abierto ? '1' : '0']);
        if (!$n) $this->db->insert('CONFIGURACION', ['CONF_CLAVE' => 'HORARIO_ABIERTO', 'CONF_VALOR' => $abierto ? '1' : '0']);
    }

    // ---------- consultas ----------

    /** Turnos con los estudiantes activos que tiene cada uno (sin contar a $excepto) */
    public function turnos(?int $excepto = null): array
    {
        return array_map(fn ($t) => ['id' => (int) $t['id'], 'dia' => (int) $t['dia'], 'cupo' => (int) $t['cupo'], 'ocupados' => (int) $t['ocupados']] + $t, $this->db->fetchAllAssociative(
            'SELECT t.TUHO_ID AS "id", t.TUHO_DIA AS "dia", t.TUHO_INICIO AS "inicio", t.TUHO_FIN AS "fin", t.TUHO_CUPO AS "cupo",
                    (SELECT COUNT(*) FROM HORARIO_PRACTICANTE h JOIN PRACTICANTE p ON p.PRAC_ID = h.PRAC_ID
                      WHERE h.TUHO_ID = t.TUHO_ID AND p.PRAC_ACTIVO = 1 AND p.PRAC_ID <> :e) AS "ocupados"
               FROM TURNO_HORARIO t ORDER BY t.TUHO_DIA, t.TUHO_INICIO', ['e' => $excepto ?? 0]));
    }

    public function turnoDe(?int $pracId): ?int
    {
        $t = $pracId ? $this->db->fetchOne('SELECT TUHO_ID FROM HORARIO_PRACTICANTE WHERE PRAC_ID = :p', ['p' => $pracId]) : false;
        return $t === false ? null : (int) $t;
    }

    /** Horario de todos los practicantes: [PRAC_ID => ['1-08:00-10:00']] */
    public function mapa(): array
    {
        $r = [];
        foreach ($this->db->fetchAllAssociative('SELECT h.PRAC_ID, t.TUHO_DIA, t.TUHO_INICIO, t.TUHO_FIN FROM HORARIO_PRACTICANTE h JOIN TURNO_HORARIO t ON t.TUHO_ID = h.TUHO_ID') as $f) {
            $r[(int) $f['PRAC_ID']][] = "{$f['TUHO_DIA']}-{$f['TUHO_INICIO']}-{$f['TUHO_FIN']}";
        }
        return $r;
    }

    public function de(?int $pracId): array
    {
        return $pracId ? ($this->mapa()[$pracId] ?? []) : [];
    }

    // ---------- turno del estudiante ----------

    /** Asigna (o quita, con null) el turno del practicante respetando el cupo. Debe llamarse dentro de una transacción. */
    public function asignar(int $pracId, ?int $turnoId): void
    {
        $this->bloquear();
        if ($turnoId !== null) {
            $t = $this->turno($turnoId);
            $ocupados = (int) $this->db->fetchOne('SELECT COUNT(*) FROM HORARIO_PRACTICANTE h JOIN PRACTICANTE p ON p.PRAC_ID = h.PRAC_ID WHERE h.TUHO_ID = :t AND p.PRAC_ACTIVO = 1 AND p.PRAC_ID <> :p', ['t' => $turnoId, 'p' => $pracId]);
            if ($ocupados >= (int) $t['TUHO_CUPO']) Entrada::error('El turno del ' . self::nombre((int) $t['TUHO_DIA'], $t['TUHO_INICIO'], $t['TUHO_FIN']) . " ya llenó su cupo de {$t['TUHO_CUPO']}. Aumenta el cupo o escoge otro turno");
        }
        $this->db->executeStatement('DELETE FROM HORARIO_PRACTICANTE WHERE PRAC_ID = :p', ['p' => $pracId]);
        if ($turnoId !== null) $this->db->insert('HORARIO_PRACTICANTE', ['PRAC_ID' => $pracId, 'TUHO_ID' => $turnoId]);
    }

    /** Al reactivar a un estudiante, pierde su turno si se llenó mientras tanto. @return int turnos que debe volver a escoger */
    public function liberarSinCupo(int $pracId): int
    {
        $this->bloquear();
        $t = $this->turnoDe($pracId);
        if ($t === null) return 0;
        $turno = current(array_filter($this->turnos($pracId), fn ($x) => $x['id'] === $t));
        if ($turno && $turno['ocupados'] < $turno['cupo']) return 0;
        return $this->db->executeStatement('DELETE FROM HORARIO_PRACTICANTE WHERE PRAC_ID = :p', ['p' => $pracId]);
    }

    // ---------- turnos que abre la directora ----------

    /**
     * Abre turnos en bloques: por ejemplo de lunes a viernes, de 8:00 a 12:00, en bloques de 2 horas (dos turnos por día).
     * $duracion en minutos; 0 = un solo turno con todo el rango. @return int turnos creados
     */
    public function crear(array $dias, string $desde, string $hasta, int $duracion, int $cupo): int
    {
        $dias = array_values(array_unique(array_map('intval', $dias)));
        if (!$dias || array_diff($dias, array_keys(self::DIAS))) Entrada::error('Escoge al menos un día de lunes a viernes.');
        [$a, $b] = self::rango($desde, $hasta);
        $cupo = self::cupo($cupo);
        $paso = $duracion ?: $b - $a;
        if ($paso < 30 || $paso > 12 * 60) Entrada::error('La duración de cada turno debe estar entre 30 minutos y 12 horas.');
        if (($b - $a) % $paso !== 0) Entrada::error('El rango de ' . self::hora12($desde) . ' a ' . self::hora12($hasta) . ' no se divide en turnos exactos de ' . self::duracionTexto($paso) . '. Ajusta la hora final o la duración.');

        $this->bloquear();
        $nuevos = [];
        foreach ($dias as $d) {
            for ($i = $a; $i < $b; $i += $paso) $nuevos[] = [$d, self::hhmm($i), self::hhmm($i + $paso)];
        }
        $choques = [];
        foreach ($nuevos as [$d, $i, $f]) {
            foreach ($this->cruces($d, $i, $f) as $c) $choques[] = self::nombre($d, $c['TUHO_INICIO'], $c['TUHO_FIN']);
        }
        if ($choques) Entrada::error('Se cruzan con turnos que ya existen (' . implode('; ', array_unique($choques)) . '). Edítalos o elimínalos primero.');
        foreach ($nuevos as [$d, $i, $f]) {
            $this->db->executeStatement('INSERT INTO TURNO_HORARIO (TUHO_ID, TUHO_DIA, TUHO_INICIO, TUHO_FIN, TUHO_CUPO) VALUES (SEQ_TURNO_HORARIO.NEXTVAL, :d, :i, :f, :c)', ['d' => $d, 'i' => $i, 'f' => $f, 'c' => $cupo]);
        }
        return count($nuevos);
    }

    public function editar(int $id, string $inicio, string $fin, int $cupo): void
    {
        $this->bloquear();
        $t = $this->turno($id);
        self::rango($inicio, $fin);
        $cupo = self::cupo($cupo);
        $ocupados = current(array_filter($this->turnos(), fn ($x) => $x['id'] === $id))['ocupados'] ?? 0;
        if ($cupo < $ocupados) Entrada::error("El turno ya tiene $ocupados estudiantes: el cupo no puede ser menor. Mueve primero a algunos a otro turno.");
        if ($c = $this->cruces((int) $t['TUHO_DIA'], $inicio, $fin, $id)) Entrada::error('Se cruza con otro turno (' . self::nombre((int) $t['TUHO_DIA'], $c[0]['TUHO_INICIO'], $c[0]['TUHO_FIN']) . ').');
        $this->db->update('TURNO_HORARIO', ['TUHO_INICIO' => $inicio, 'TUHO_FIN' => $fin, 'TUHO_CUPO' => $cupo], ['TUHO_ID' => $id]);
    }

    public function eliminar(int $id): void
    {
        $this->bloquear();
        $this->turno($id);
        $n = (int) $this->db->fetchOne('SELECT COUNT(*) FROM HORARIO_PRACTICANTE WHERE TUHO_ID = :t', ['t' => $id]);
        if ($n) Entrada::error("Este turno tiene $n estudiante(s). Muévelos a otro turno antes de eliminarlo.");
        $this->db->executeStatement('DELETE FROM TURNO_HORARIO WHERE TUHO_ID = :t', ['t' => $id]);
    }

    public function turno(int $id): array
    {
        return $this->db->fetchAssociative('SELECT * FROM TURNO_HORARIO WHERE TUHO_ID = :t', ['t' => $id]) ?: Entrada::error('El turno no existe: actualiza la página.');
    }

    private function cruces(int $dia, string $inicio, string $fin, ?int $excepto = null): array
    {
        return $this->db->fetchAllAssociative('SELECT TUHO_INICIO, TUHO_FIN FROM TURNO_HORARIO WHERE TUHO_DIA = :d AND TUHO_INICIO < :f AND TUHO_FIN > :i AND TUHO_ID <> :e ORDER BY TUHO_INICIO',
            ['d' => $dia, 'i' => $inicio, 'f' => $fin, 'e' => $excepto ?? 0]);
    }

    /** Evita que dos personas tomen el último cupo a la vez (se libera al terminar la transacción) */
    private function bloquear(): void
    {
        $this->db->executeStatement('LOCK TABLE HORARIO_PRACTICANTE IN EXCLUSIVE MODE');
    }

    // ---------- validación y textos ----------

    /** @return array{int, int} minutos desde la medianoche */
    private static function rango(string $inicio, string $fin): array
    {
        foreach ([$inicio, $fin] as $h) {
            if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $h)) Entrada::error('Escribe las horas en formato HH:MM.');
        }
        if ($inicio < self::DESDE || $fin > self::HASTA) Entrada::error('Los turnos deben estar entre las ' . self::hora12(self::DESDE) . ' y las ' . self::hora12(self::HASTA));
        if ($fin <= $inicio) Entrada::error('La hora final debe ser posterior a la inicial.');
        return [self::minutos($inicio), self::minutos($fin)];
    }

    private static function cupo(int $cupo): int
    {
        if ($cupo < 1 || $cupo > 99) Entrada::error('El cupo debe estar entre 1 y 99 estudiantes.');
        return $cupo;
    }

    private static function minutos(string $h): int { return (int) substr($h, 0, 2) * 60 + (int) substr($h, 3, 2); }
    private static function hhmm(int $m): string { return sprintf('%02d:%02d', intdiv($m, 60), $m % 60); }

    public static function hora12(string $h): string
    {
        $m = self::minutos($h);
        $hh = intdiv($m, 60);
        $s = sprintf('%d:%02d', ($hh + 11) % 12 + 1, $m % 60);
        return $s . ($hh < 12 ? ' a. m.' : ($hh === 12 ? ' m.' : ' p. m.'));
    }

    private static function duracionTexto(int $min): string
    {
        return $min % 60 ? "$min minutos" : (($h = intdiv($min, 60)) === 1 ? '1 hora' : "$h horas");
    }

    public static function nombre(int $dia, string $inicio, string $fin): string
    {
        return self::DIAS[$dia] . ' de ' . self::hora12($inicio) . ' a ' . self::hora12($fin);
    }
}
