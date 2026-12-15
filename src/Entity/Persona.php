<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla PERSONA (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'PERSONA')]
class Persona
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_PERSONA', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'PERS_ID', type: 'integer')]
    public ?int $id = null;

    #[ORM\OneToOne(targetEntity: Contraparte::class)]
    #[ORM\JoinColumn(name: 'CONT_ID', referencedColumnName: 'CONT_ID', nullable: false)]
    public Contraparte $contraparte;

    #[ORM\ManyToOne(targetEntity: TipoDocumento::class)]
    #[ORM\JoinColumn(name: 'TIDO_ID', referencedColumnName: 'TIDO_ID', nullable: true)]
    public ?TipoDocumento $tipoDocumento = null;

    #[ORM\Column(name: 'PERS_NRODI', type: 'string', length: 15, nullable: true)]
    public ?string $nrodi = null;

    #[ORM\Column(name: 'PERS_APELLIDO1', type: 'string', length: 50)]
    public string $apellido1;

    #[ORM\Column(name: 'PERS_APELLIDO2', type: 'string', length: 50, nullable: true)]
    public ?string $apellido2 = null;

    #[ORM\Column(name: 'PERS_NOMBRE1', type: 'string', length: 50)]
    public string $nombre1;

    #[ORM\Column(name: 'PERS_NOMBRE2', type: 'string', length: 50, nullable: true)]
    public ?string $nombre2 = null;

    #[ORM\Column(name: 'PERS_CELULAR', type: 'string', length: 15, nullable: true)]
    public ?string $celular = null;

    #[ORM\Column(name: 'PERS_EMAIL', type: 'string', length: 320, nullable: true)]
    public ?string $email = null;

    #[ORM\Column(name: 'PERS_DIRECCION', type: 'string', length: 200, nullable: true)]
    public ?string $direccion = null;
}
