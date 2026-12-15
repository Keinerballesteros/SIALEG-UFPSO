<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla APROBACION_COORDINADOR_CASO (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'APROBACION_COORDINADOR_CASO')]
class AprobacionCoordinadorCaso
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_APROBACION_COORDINADOR_CASO', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'APCC_ID', type: 'integer')]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Coordinador::class)]
    #[ORM\JoinColumn(name: 'COOR_ID', referencedColumnName: 'COOR_ID', nullable: false)]
    public Coordinador $coordinador;

    #[ORM\ManyToOne(targetEntity: CierreCaso::class)]
    #[ORM\JoinColumn(name: 'CICA_ID', referencedColumnName: 'CICA_ID', nullable: false)]
    public CierreCaso $cierreCaso;

    #[ORM\Column(name: 'APCC_VOBO', type: 'string', length: 2)]
    public string $vobo;

    #[ORM\Column(name: 'APCC_OBSERVACIONES', type: 'string', length: 1500, nullable: true)]
    public ?string $observaciones = null;

    #[ORM\Column(name: 'APCC_FECHA', type: 'datetime_immutable')]
    public \DateTimeImmutable $fecha;

    #[ORM\Column(name: 'APCC_FIRMA', type: 'blob', nullable: true)]
    public mixed $firma = null;
}
