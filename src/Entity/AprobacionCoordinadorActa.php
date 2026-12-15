<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla APROBACION_COORDINADOR_ACTA (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'APROBACION_COORDINADOR_ACTA')]
class AprobacionCoordinadorActa
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_APROBACION_COORDINADOR_ACTA', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'APCA_ID', type: 'integer')]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Coordinador::class)]
    #[ORM\JoinColumn(name: 'COOR_ID', referencedColumnName: 'COOR_ID', nullable: false)]
    public Coordinador $coordinador;

    #[ORM\ManyToOne(targetEntity: ActaRepartoEntrevista::class)]
    #[ORM\JoinColumn(name: 'ACRE_RADICADO', referencedColumnName: 'ACRE_RADICADO', nullable: false)]
    public ActaRepartoEntrevista $actaRepartoEntrevista;

    #[ORM\Column(name: 'APCA_VOBO', type: 'string', length: 2)]
    public string $vobo;

    #[ORM\Column(name: 'APCA_OBSERVACIONES', type: 'string', length: 1500, nullable: true)]
    public ?string $observaciones = null;

    #[ORM\Column(name: 'APCA_FECHA', type: 'datetime_immutable')]
    public \DateTimeImmutable $fecha;

    #[ORM\Column(name: 'APCA_FIRMA', type: 'blob', nullable: true)]
    public mixed $firma = null;
}
