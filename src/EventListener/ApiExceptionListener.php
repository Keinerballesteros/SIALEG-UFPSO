<?php
namespace App\EventListener;

use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Las rutas /api siempre responden JSON { error, mensaje } para que React muestre el mensaje.
 */
#[AsEventListener(event: KernelEvents::EXCEPTION, priority: -10)]
final class ApiExceptionListener
{
    public function __construct(private LoggerInterface $logger) {}

    public function __invoke(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api')) {
            return;
        }
        $e = $event->getThrowable();

        if ($e instanceof HttpExceptionInterface) {
            $status = $e->getStatusCode();
            $mensaje = $e->getMessage() ?: 'Error en la solicitud.';
        } elseif ($e instanceof AccessDeniedException) {
            $status = 403;
            $mensaje = 'No tienes permiso para esta acción.';
        } else {
            $this->logger->error($e->getMessage(), ['exception' => $e]);
            $status = 500;
            $mensaje = 'Ocurrió un error inesperado. Intenta de nuevo o contacta al administrador.';
        }

        $event->setResponse(new JsonResponse(['error' => $status, 'mensaje' => $mensaje], $status));
    }
}
