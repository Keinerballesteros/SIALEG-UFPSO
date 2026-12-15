<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla REPRESENTANTE (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'REPRESENTANTE')]
class Representante
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_REPRESENTANTE', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'REPR_ID', type: 'integer')]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Entidad::class)]
    #[ORM\JoinColumn(name: 'ENTI_ID', referencedColumnName: 'ENTI_ID', nullable: false)]
    public Entidad $entidad;

    #[ORM\ManyToOne(targetEntity: TipoRepresentante::class)]
    #[ORM\JoinColumn(name: 'TREP_ID', referencedColumnName: 'TREP_ID', nullable: false)]
    public TipoRepresentante $tipo;

    #[ORM\Column(name: 'REPR_APELLIDO1', type: 'string', length: 50)]
    public string $apellido1;

    #[ORM\Column(name: 'REPR_APELLIDO2', type: 'string', length: 50, nullable: true)]
    public ?string $apellido2 = null;

    #[ORM\Column(name: 'REPR_NOMBRE1', type: 'string', length: 50)]
    public string $nombre1;

    #[ORM\Column(name: 'REPR_NOMBRE2', type: 'string', length: 50, nullable: true)]
    public ?string $nombre2 = null;

    #[ORM\Column(name: 'REPR_CELULAR', type: 'string', length: 15, nullable: true)]
    public ?string $celular = null;

    #[ORM\Column(name: 'REPR_EMAIL', type: 'string', length: 320, nullable: true)]
    public ?string $email = null;
}
