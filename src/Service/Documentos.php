<?php
namespace App\Service;

use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\Shared\Html;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Twig\Environment;

/**
 * Genera los documentos del consultorio (PDF y Word) con el encabezado y el pie de página institucionales
 * que están en assets/images (encabezado_entrevista.jpg y pie_de_pagina.jpg).
 */
final class Documentos
{
    public function __construct(
        private Environment $twig,
        #[Autowire('%kernel.project_dir%')] private string $dir,
    ) {}

    private function imagen(string $archivo): string
    {
        return "{$this->dir}/assets/images/$archivo";
    }

    private function dataUri(string $archivo): string
    {
        $ruta = $this->imagen($archivo);
        $mime = str_ends_with($archivo, '.png') ? 'image/png' : 'image/jpeg';
        return "data:$mime;base64," . base64_encode((string) file_get_contents($ruta));
    }

    /**
     * @param string $plantilla plantilla Twig dentro de templates/documentos (sin extensión)
     */
    public function pdf(string $plantilla, array $datos, bool $portada = false): string
    {
        $html = $this->twig->render("documentos/$plantilla.html.twig", $datos + [
            'formato' => 'pdf',
            'encabezado' => $this->dataUri('encabezado_entrevista.jpg'),
            'pie' => $this->dataUri('pie_de_pagina.jpg'),
            'portada' => $portada ? $this->dataUri('portada_entrevista.jpeg') : null,
        ]);

        $opciones = new Options();
        $opciones->set('isRemoteEnabled', false);
        $opciones->set('defaultFont', 'Helvetica');
        $opciones->setChroot($this->dir);
        $dompdf = new Dompdf($opciones);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('letter');
        $dompdf->render();

        // Numeración de páginas en el pie
        $canvas = $dompdf->getCanvas();
        $fuente = $dompdf->getFontMetrics()->getFont('Helvetica');
        $canvas->page_text(530, 770, 'Pág. {PAGE_NUM} de {PAGE_COUNT}', $fuente, 7, [0.4, 0.4, 0.4]);

        return $dompdf->output();
    }

    public function docx(string $plantilla, array $datos): string
    {
        $html = $this->twig->render("documentos/$plantilla.html.twig", $datos + ['formato' => 'docx']);
        // Solo el contenido del <body>: PhpWord interpreta HTML sencillo (párrafos, tablas, negritas, imágenes)
        if (preg_match('#<body[^>]*>(.*)</body>#s', $html, $m)) {
            $html = $m[1];
        }
        $html = preg_replace('/>\s+</', '><', trim($html));
        // PhpWord exige XHTML: etiquetas vacías cerradas y sin atributos de clase
        $html = preg_replace('#<(br|img|hr)\b([^>]*?)\s*/?>#i', '<$1$2/>', $html);
        $html = preg_replace('#\sclass="[^"]*"#', '', $html);

        $word = new PhpWord();
        $word->setDefaultFontName('Arial');
        $word->setDefaultFontSize(10);
        $seccion = $word->addSection([
            'paperSize' => 'Letter',
            'marginTop' => 1700, 'marginBottom' => 1500, 'marginLeft' => 1000, 'marginRight' => 1000,
            'headerHeight' => 300, 'footerHeight' => 300,
        ]);
        $seccion->addHeader()->addImage($this->imagen('encabezado_entrevista.jpg'), ['width' => 500, 'height' => 78, 'alignment' => 'center']);
        $pie = $seccion->addFooter();
        $pie->addImage($this->imagen('pie_de_pagina.jpg'), ['width' => 470, 'height' => 78, 'alignment' => 'center']);

        // PhpWord guarda las firmas como imágenes temporales: van a una carpeta propia que se elimina al terminar
        $antes = Settings::getTempDir();
        $dir = sys_get_temp_dir() . '/word_' . bin2hex(random_bytes(8));
        mkdir($dir, 0700);
        Settings::setTempDir($dir);
        try {
            Html::addHtml($seccion, $html, false, false);
            $tmp = "$dir/documento.docx";
            IOFactory::createWriter($word, 'Word2007')->save($tmp);
            return (string) file_get_contents($tmp);
        } finally {
            Settings::setTempDir($antes);
            foreach (glob("$dir/*") ?: [] as $f) @unlink($f);
            @rmdir($dir);
        }
    }

    /** Genera el documento en el formato pedido (pdf | docx) y lo devuelve como descarga */
    public function respuesta(string $plantilla, array $datos, string $nombre, string $formato = 'pdf', bool $portada = false): Response
    {
        return match ($formato) {
            'pdf' => self::archivo($this->pdf($plantilla, $datos, $portada), "$nombre.pdf", 'application/pdf', true),
            'docx' => self::archivo($this->docx($plantilla, $datos), "$nombre.docx",
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
            default => throw new BadRequestHttpException('Formato no soportado: usa pdf o docx.'),
        };
    }

    public static function archivo(string $contenido, string $nombre, string $mime, bool $enLinea = false): Response
    {
        $r = new Response($contenido);
        $r->headers->set('Content-Type', $mime);
        $ascii = preg_replace('/[^A-Za-z0-9._-]/', '_', iconv('UTF-8', 'ASCII//TRANSLIT', $nombre) ?: 'archivo');
        $r->headers->set('Content-Disposition', HeaderUtils::makeDisposition(
            $enLinea ? HeaderUtils::DISPOSITION_INLINE : HeaderUtils::DISPOSITION_ATTACHMENT, $nombre, $ascii
        ));
        $r->headers->set('Cache-Control', 'private, no-store');
        return $r;
    }
}
