<?php
namespace App\Controller\Api;

use App\Service\Audiencias;
use App\Service\Practicas;
use Doctrine\DBAL\Connection;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/notificaciones')]
class NotificacionController extends ApiBase
{
    public function __construct(private Connection $db, private Audiencias $audiencias, private Practicas $practicas, private CacheItemPoolInterface $cache) {}

    #[Route('', methods: ['GET'])]
    public function listar(): JsonResponse
    {
        $u = $this->usuario();
        $this->recordatoriosPendientes();
        $filas = $this->db->fetchAllAssociative(
            'SELECT NOTI_ID AS "id", NOTI_TITULO AS "titulo", NOTI_MENSAJE AS "mensaje", NOTI_URL AS "url", NOTI_FECHA AS "fecha", NOTI_LEIDA AS "leida"
               FROM NOTIFICACION WHERE NOTI_CODIGOUNI = :c ORDER BY NOTI_FECHA DESC, NOTI_ID DESC FETCH FIRST 50 ROWS ONLY', ['c' => $u->codigoUni]);
        $sinLeer = (int) $this->db->fetchOne('SELECT COUNT(*) FROM NOTIFICACION WHERE NOTI_CODIGOUNI = :c AND NOTI_LEIDA = 0', ['c' => $u->codigoUni]);
        return $this->json(['sinLeer' => $sinLeer, 'items' => array_map(fn ($f) => ['leida' => (bool) $f['leida']] + $f, $filas)]);
    }

    #[Route('/{id<\d+>}/leida', methods: ['POST'])]
    public function leida(int $id): JsonResponse
    {
        $this->db->executeStatement('UPDATE NOTIFICACION SET NOTI_LEIDA = 1 WHERE NOTI_ID = :i AND NOTI_CODIGOUNI = :c', ['i' => $id, 'c' => $this->usuario()->codigoUni]);
        return $this->json(['ok' => true]);
    }

    #[Route('/leer-todas', methods: ['POST'])]
    public function leerTodas(): JsonResponse
    {
        $this->db->executeStatement('UPDATE NOTIFICACION SET NOTI_LEIDA = 1 WHERE NOTI_CODIGOUNI = :c', ['c' => $this->usuario()->codigoUni]);
        return $this->json(['ok' => true]);
    }

    #[Route('/{id<\d+>}', methods: ['DELETE'])]
    public function eliminar(int $id): JsonResponse
    {
        $this->db->executeStatement('DELETE FROM NOTIFICACION WHERE NOTI_ID = :i AND NOTI_CODIGOUNI = :c', ['i' => $id, 'c' => $this->usuario()->codigoUni]);
        return $this->json(['ok' => true]);
    }

    /** Vacía la bandeja de las notificaciones ya leídas */
    #[Route('/leidas', methods: ['DELETE'])]
    public function eliminarLeidas(): JsonResponse
    {
        $n = $this->db->executeStatement('DELETE FROM NOTIFICACION WHERE NOTI_CODIGOUNI = :c AND NOTI_LEIDA = 1', ['c' => $this->usuario()->codigoUni]);
        return $this->json(['eliminadas' => $n]);
    }

    /** Respaldo del cron: si nadie ejecutó el comando de recordatorios en 15 minutos, se ejecuta aquí */
    private function recordatoriosPendientes(): void
    {
        $item = $this->cache->getItem('sialeg.recordatorios');
        if ($item->isHit()) return;
        $item->set(true)->expiresAfter(900);
        $this->cache->save($item);
        try {
            $this->practicas->inactivarVencidos();
            $this->audiencias->enviarRecordatorios();
        } catch (\Throwable) {
            // nunca debe impedir mostrar las notificaciones
        }
    }
}
