<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla NOTIFICACION (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'NOTIFICACION')]
class Notificacion
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_NOTIFICACION', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'NOTI_ID', type: 'integer')]
    public ?int $id = null;

    #[ORM\Column(name: 'NOTI_CODIGOUNI', type: 'string', length: 7)]
    public string $codigoUni;

    #[ORM\Column(name: 'NOTI_TITULO', type: 'string', length: 200)]
    public string $titulo;

    #[ORM\Column(name: 'NOTI_MENSAJE', type: 'string', length: 1000)]
    public string $mensaje;

    #[ORM\Column(name: 'NOTI_URL', type: 'string', length: 300, nullable: true)]
    public ?string $url = null;

    #[ORM\Column(name: 'NOTI_FECHA', type: 'datetime_immutable')]
    public \DateTimeImmutable $fecha;

    #[ORM\Column(name: 'NOTI_LEIDA', type: 'boolean')]
    public bool $leida = false;

    #[ORM\Column(name: 'NOTI_CORREOENVIADO', type: 'boolean')]
    public bool $correoEnviado = false;
}
