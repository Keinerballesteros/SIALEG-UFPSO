<?php
namespace App\Controller\Api;

use Doctrine\DBAL\Connection;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * "¡Consulta tu proceso aquí!" (pantalla de inicio): con el radicado y su documento, el usuario ve únicamente el texto que el
 * estudiante escribió para informarle y que el asesor ya aprobó. Por seguridad no se muestra nada más del expediente.
 */
class PublicoController extends AbstractController
{
    public function __construct(private Connection $db, private CacheItemPoolInterface $cache) {}

    #[Route('/api/publico/consulta', methods: ['POST'])]
    public function __invoke(Request $r): JsonResponse
    {
        // Límite sencillo: 10 consultas por IP cada 10 minutos
        $item = $this->cache->getItem('publico.' . md5((string) $r->getClientIp()));
        $n = $item->isHit() ? (int) $item->get() : 0;
        if ($n >= 10) throw new TooManyRequestsHttpException(600, 'Demasiadas consultas. Intenta de nuevo en unos minutos.');
        $this->cache->save($item->set($n + 1)->expiresAfter(600));

        $d = json_decode($r->getContent() ?: '[]', true) ?? [];
        $rad = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($d['radicado'] ?? '')));
        $doc = strtoupper(trim((string) ($d['documento'] ?? '')));
        if ($rad === '' || $doc === '') throw new UnprocessableEntityHttpException('Escribe el radicado y tu número de documento.');

        $existe = $this->db->fetchOne(
            "SELECT 1 FROM CASO c JOIN ACTA_REPARTO_ENTREVISTA a ON a.ACRE_RADICADO = c.ACRE_RADICADO JOIN SOLICITANTE s ON s.SOLI_ID = a.SOLI_ID
              WHERE c.CASO_RADICADO = :r AND s.SOLI_NRODI = :d AND c.CASO_ESTADO <> 'BORRADOR'", ['r' => $rad, 'd' => $doc]);
        if (!$existe) {
            return $this->json(['encontrado' => false, 'mensaje' => 'No encontramos un caso con esos datos. Verifica el radicado y el documento.']);
        }
        // La información vigente es la de la última actuación aprobada por el asesor
        $info = $this->db->fetchAssociative(
            "SELECT x.AAPR_INFOUSUARIO AS \"texto\", (SELECT MAX(z.AAAP_FECHA) FROM APROBACION_ASESOR_AAPR z WHERE z.AAPR_ID = x.AAPR_ID AND z.AAAP_VOBO = 'SI') AS \"fecha\"
               FROM ACTUACION_ADICIONAL_PROCESO x WHERE x.CASO_RADICADO = :r AND x.AAPR_ESTADO = 'APROBADA' AND x.AAPR_INFOUSUARIO IS NOT NULL
              ORDER BY 2 DESC, x.AAPR_ID DESC FETCH FIRST 1 ROWS ONLY", ['r' => $rad]);
        return $this->json(['encontrado' => true, 'radicado' => $rad, 'informacion' => $info['texto'] ?? null, 'fecha' => $info['fecha'] ?? null]);
    }
}
