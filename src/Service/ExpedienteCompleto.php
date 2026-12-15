<?php
namespace App\Service;

use Psr\Log\LoggerInterface;

/**
 * Expediente del caso en un solo PDF con sus anexos incorporados (únicamente documentos e imágenes).
 * Los PDF se unen con qpdf; Word, Excel, PowerPoint y texto se convierten con LibreOffice; las imágenes van en su propia página.
 * Audios, videos y archivos que no se puedan abrir quedan en la lista como «disponible en SIALEG».
 */
final class ExpedienteCompleto
{
    private const OFICINA = ['doc', 'docx', 'odt', 'rtf', 'xls', 'xlsx', 'ods', 'ppt', 'pptx', 'odp', 'txt', 'csv'];
    private const MAX_PIXELES = 40_000_000;

    public function __construct(private Documentos $documentos, private Anexos $anexos, private LoggerInterface $logger) {}

    public function generar(array $datos): string
    {
        $dir = sys_get_temp_dir() . '/expediente_' . bin2hex(random_bytes(8));
        mkdir($dir, 0700);
        try {
            $anexos = array_reverse($datos['detalle']['anexos']);   // del más antiguo al más reciente
            $unir = $this->disponible('qpdf');
            $partes = [];
            foreach ($anexos as $i => &$a) {
                $a['incorporado'] = false;
                if (!$unir) continue;
                try {
                    $nuevas = $this->anexo($a, $i + 1, $dir);
                } catch (\Throwable $e) {
                    $this->logger->warning("No se pudo incorporar el anexo {$a['id']}: {$e->getMessage()}");
                    $nuevas = [];
                }
                $a['incorporado'] = $nuevas !== [];
                array_push($partes, ...$nuevas);
            }
            unset($a);
            $datos['anexosLista'] = $anexos;
            $principal = $this->documentos->pdf('expediente', $datos, true);
            if (!$partes) return $principal;

            file_put_contents("$dir/000.pdf", $principal);
            $args = ['qpdf', '--empty', '--pages'];
            foreach (["$dir/000.pdf", ...$partes] as $p) array_push($args, $p, '1-z');
            array_push($args, '--', "$dir/final.pdf");
            // 0 = correcto, 3 = correcto con advertencias
            if (!in_array($this->ejecutar($args, 120), [0, 3], true) || !is_file("$dir/final.pdf")) {
                $this->logger->error('No se pudieron unir los anexos del expediente.');
                return $principal;
            }
            return (string) file_get_contents("$dir/final.pdf");
        } finally {
            $this->borrar($dir);
        }
    }

    /** @return string[] PDF que componen el anexo (carátula y contenido); vacío si no se puede incorporar */
    private function anexo(array $a, int $n, string $dir): array
    {
        $ext = strtolower(pathinfo($a['nombre'], PATHINFO_EXTENSION));
        $mime = (string) $a['mime'];
        if (preg_match('#^(audio|video)/#', $mime)) return [];
        $contenido = $this->anexos->leer((int) $a['id'])['contenido'];

        if (str_starts_with($mime, 'image/')) {
            $imagen = $this->imagen($contenido);
            if (!$imagen) return [];
            $ruta = "$dir/a{$n}.pdf";
            file_put_contents($ruta, $this->documentos->pdf('anexo', ['numero' => $n, 'anexo' => $a] + $imagen));
            return [$ruta];
        }

        $pdf = "$dir/a{$n}_contenido.pdf";
        if (str_starts_with(ltrim(substr($contenido, 0, 1024)), '%PDF')) {
            file_put_contents("$dir/a{$n}_original.pdf", $contenido);
            // Reescribe el PDF (repara, quita restricciones sin contraseña); si está dañado o cifrado no se incorpora
            if (!in_array($this->ejecutar(['qpdf', '--decrypt', "$dir/a{$n}_original.pdf", $pdf], 60), [0, 3], true)) return [];
        } elseif (in_array($ext, self::OFICINA, true) && $this->disponible('soffice')) {
            $origen = "$dir/a{$n}_contenido.$ext";
            // LibreOffice reconoce los acentos del texto plano con la marca UTF-8
            if (in_array($ext, ['txt', 'csv'], true) && !str_starts_with($contenido, "\xEF\xBB\xBF")) {
                $contenido = "\xEF\xBB\xBF" . (mb_check_encoding($contenido, 'UTF-8') ? $contenido : mb_convert_encoding($contenido, 'UTF-8', 'Windows-1252'));
            }
            file_put_contents($origen, $contenido);
            $this->ejecutar(['soffice', '--headless', '--norestore', "-env:UserInstallation=file://$dir/lo", '--convert-to', 'pdf', '--outdir', $dir, $origen], 90);
        }
        if (!is_file($pdf) || filesize($pdf) === 0) return [];
        file_put_contents("$dir/a{$n}.pdf", $this->documentos->pdf('anexo', ['numero' => $n, 'anexo' => $a, 'imagen' => null]));
        return ["$dir/a{$n}.pdf", $pdf];
    }

    /** Imagen lista para la página: JPEG derecho, de máximo 1600 px, con su tamaño en centímetros */
    private function imagen(string $contenido): ?array
    {
        $info = @getimagesizefromstring($contenido);
        if (!$info || $info[0] * $info[1] > self::MAX_PIXELES) return null;
        $im = @imagecreatefromstring($contenido);
        if (!$im) return null;
        // Las fotos del celular guardan la orientación aparte
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $f = fopen('php://temp', 'r+');
            fwrite($f, $contenido);
            rewind($f);
            $giro = [3 => 180, 6 => -90, 8 => 90][@exif_read_data($f)['Orientation'] ?? 1] ?? 0;
            fclose($f);
            if ($giro) $im = imagerotate($im, $giro, 0);
        }
        [$w, $h] = [imagesx($im), imagesy($im)];
        $escala = min(1, 1600 / max($w, $h));
        [$nw, $nh] = [max(1, (int) ($w * $escala)), max(1, (int) ($h * $escala))];
        $fondo = imagecreatetruecolor($nw, $nh);
        imagefill($fondo, 0, 0, imagecolorallocate($fondo, 255, 255, 255));
        imagecopyresampled($fondo, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
        ob_start();
        imagejpeg($fondo, null, 85);
        $jpeg = (string) ob_get_clean();
        // Espacio útil de la hoja: 17 x 18 cm
        $f = min(17 / $nw, 18 / $nh);
        return ['imagen' => 'data:image/jpeg;base64,' . base64_encode($jpeg), 'ancho' => round($nw * $f, 2), 'alto' => round($nh * $f, 2)];
    }

    private array $programas = [];

    private function disponible(string $programa): bool
    {
        return $this->programas[$programa] ??= $this->ejecutar(['which', $programa], 5) === 0;
    }

    private function ejecutar(array $comando, int $segundos): int
    {
        $p = @proc_open(['timeout', '-k', '5', (string) $segundos, ...$comando], [['file', '/dev/null', 'r'], ['file', '/dev/null', 'w'], ['file', '/dev/null', 'w']], $t, null, ['HOME' => sys_get_temp_dir(), 'PATH' => (string) getenv('PATH')]);
        return is_resource($p) ? proc_close($p) : -1;
    }

    private function borrar(string $dir): void
    {
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $f) $f->isDir() && !$f->isLink() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
        @rmdir($dir);
    }
}
