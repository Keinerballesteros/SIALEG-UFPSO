<?php
namespace App\Service;

use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Twig\Environment;

/**
 * Notificaciones dentro de la app (campana) y por correo electrónico (Gmail / Google Workspace vía MAILER_DSN).
 * Un fallo del correo nunca interrumpe la operación: queda registrado en el log y la notificación en la app se conserva.
 */
final class Notificador
{
    public function __construct(
        private Connection $db,
        private MailerInterface $mailer,
        private Environment $twig,
        private LoggerInterface $logger,
        #[Autowire('%env(APP_URL)%')] private string $appUrl,
        #[Autowire('%env(MAILER_FROM)%')] private string $remitente,
        #[Autowire('%kernel.project_dir%')] private string $dir,
    ) {}

    /**
     * @param string|string[] $codigos códigos universitarios de los destinatarios
     */
    public function notificar(string|array $codigos, string $titulo, string $mensaje, ?string $url = null, bool $correo = true): void
    {
        foreach (array_unique(array_filter((array) $codigos)) as $codigo) {
            $this->db->executeStatement(
                'INSERT INTO NOTIFICACION (NOTI_ID, NOTI_CODIGOUNI, NOTI_TITULO, NOTI_MENSAJE, NOTI_URL, NOTI_FECHA, NOTI_LEIDA, NOTI_CORREOENVIADO)
                 VALUES (SEQ_NOTIFICACION.NEXTVAL, :c, :t, :m, :u, SYSTIMESTAMP, 0, 0)',
                ['c' => $codigo, 't' => mb_substr($titulo, 0, 200), 'm' => mb_substr($mensaje, 0, 1000), 'u' => $url]
            );
            if (!$correo) {
                continue;
            }
            $dest = $this->contacto($codigo);
            if ($dest && $dest['email'] && $this->enviar($dest['email'], $dest['nombre'], $titulo, $mensaje, $url)) {
                $this->db->executeStatement(
                    'UPDATE NOTIFICACION SET NOTI_CORREOENVIADO = 1 WHERE NOTI_ID = (SELECT MAX(NOTI_ID) FROM NOTIFICACION WHERE NOTI_CODIGOUNI = :c)',
                    ['c' => $codigo]
                );
            }
        }
    }

    /** Correo a una persona externa (por ejemplo, el solicitante que autorizó comunicaciones por correo) */
    public function correoExterno(?string $email, string $nombre, string $titulo, string $mensaje): void
    {
        if ($email) {
            $this->enviar($email, $nombre, $titulo, $mensaje, null);
        }
    }

    public function enviar(string $email, string $nombre, string $titulo, string $mensaje, ?string $url): bool
    {
        // Direcciones de prueba (usuarios sintéticos): no se envían para no generar rebotes en la cuenta de Gmail
        if (preg_match('/@([a-z0-9.-]+\.)?(test|local|invalid|example)$|@example\.(com|org|net)$/i', $email)) {
            return false;
        }
        try {
            $html = $this->twig->render('correo/notificacion.html.twig', [
                'nombre' => $nombre, 'titulo' => $titulo, 'mensaje' => $mensaje,
                'url' => $url ? rtrim($this->appUrl, '/') . $url : null,
            ]);
            $this->mailer->send((new Email())
                ->from(new Address($this->remitente, 'SIALEG - Consultorio Jurídico UFPSO'))
                ->to(new Address($email, $nombre))
                ->subject("SIALEG · $titulo")
                ->text($mensaje . ($url ? "\n\nIngresa a: " . rtrim($this->appUrl, '/') . $url : ''))
                ->html($html)
                // Logos incrustados en el correo (se ven aunque el servidor no sea accesible desde internet)
                ->embedFromPath("{$this->dir}/assets/images/SIALEGlogo.png", 'logo-sialeg', 'image/png')
                ->embedFromPath("{$this->dir}/assets/images/logoHorizontalUFPSO.png", 'logo-ufpso', 'image/png'));
            return true;
        } catch (\Throwable $e) {
            $this->logger->warning('No se pudo enviar el correo de notificación: ' . $e->getMessage(), ['email' => $email]);
            return false;
        }
    }

    /** @return array{email: ?string, nombre: string}|null */
    public function contacto(string $codigo): ?array
    {
        $r = $this->db->fetchAssociative(
            "SELECT UECP_EMAIL AS \"email\", UECP_NOMBRE1 || ' ' || UECP_APELLIDO1 AS \"nombre\" FROM TV_USUARIO_ESTUDIANTE_CON_PRERREGISTRO WHERE UECP_CODIGOUNI = :c
             UNION ALL
             SELECT UACP_EMAIL, UACP_NOMBRE1 || ' ' || UACP_APELLIDO1 FROM TV_USUARIO_ADMINISTRATIVO_CON_PRERREGISTRO WHERE UACP_CODIGOUNI = :c",
            ['c' => $codigo]
        );
        return $r ?: null;
    }

    // ----- Destinatarios frecuentes -----

    /** Director(a): quien aprueba y firma */
    public function directores(): array
    {
        return $this->db->fetchFirstColumn("SELECT c.UACP_CODIGOUNI FROM COORDINADOR c JOIN TV_USUARIO_ADMINISTRATIVO_CON_PRERREGISTRO u
            ON u.UACP_CODIGOUNI = c.UACP_CODIGOUNI WHERE c.COOR_ACTIVO = 1 AND u.ACCE_ID = 'COO'");
    }

    /** Dirección y coordinación (asignan y transfieren casos) */
    public function coordinadores(): array
    {
        return $this->db->fetchFirstColumn('SELECT UACP_CODIGOUNI FROM COORDINADOR WHERE COOR_ACTIVO = 1');
    }

    public function asesoresDeArea(string $area): array
    {
        return $this->db->fetchFirstColumn(
            'SELECT a.UACP_CODIGOUNI FROM ASESOR a JOIN AREA_DERECHO_ASESOR x ON x.ASES_ID = a.ASES_ID
              WHERE x.ARDE_ID = :ar AND a.ASES_ACTIVO = 1',
            ['ar' => $area]
        );
    }

    public function codigoPracticante(?int $pracId): ?string
    {
        return $pracId ? ($this->db->fetchOne('SELECT UECP_CODIGOUNI FROM PRACTICANTE WHERE PRAC_ID = :p', ['p' => $pracId]) ?: null) : null;
    }

    public function codigoAsesor(?int $asesId): ?string
    {
        return $asesId ? ($this->db->fetchOne('SELECT UACP_CODIGOUNI FROM ASESOR WHERE ASES_ID = :a', ['a' => $asesId]) ?: null) : null;
    }
}
