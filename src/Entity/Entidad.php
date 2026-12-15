<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla ENTIDAD (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'ENTIDAD')]
class Entidad
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_ENTIDAD', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'ENTI_ID', type: 'integer')]
    public ?int $id = null;

    #[ORM\OneToOne(targetEntity: Contraparte::class)]
    #[ORM\JoinColumn(name: 'CONT_ID', referencedColumnName: 'CONT_ID', nullable: false)]
    public Contraparte $contraparte;

    #[ORM\ManyToOne(targetEntity: TipoDocumento::class)]
    #[ORM\JoinColumn(name: 'TIDO_ID', referencedColumnName: 'TIDO_ID', nullable: true)]
    public ?TipoDocumento $tipoDocumento = null;

    #[ORM\Column(name: 'ENTI_NRODI', type: 'string', length: 15, nullable: true)]
    public ?string $nrodi = null;

    #[ORM\Column(name: 'ENTI_NOMBRE', type: 'string', length: 500)]
    public string $nombre;

    #[ORM\Column(name: 'ENTI_CELULAR', type: 'string', length: 15, nullable: true)]
    public ?string $celular = null;

    #[ORM\Column(name: 'ENTI_EMAIL', type: 'string', length: 320, nullable: true)]
    public ?string $email = null;

    #[ORM\Column(name: 'ENTI_DIRECCION', type: 'string', length: 200, nullable: true)]
    public ?string $direccion = null;
}
