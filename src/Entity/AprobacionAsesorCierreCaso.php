<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla APROBACION_ASESOR_CIERRE_CASO (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'APROBACION_ASESOR_CIERRE_CASO')]
class AprobacionAsesorCierreCaso
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_APROBACION_ASESOR_CIERRE_CASO', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'AACC_ID', type: 'integer')]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Asesor::class)]
    #[ORM\JoinColumn(name: 'ASES_ID', referencedColumnName: 'ASES_ID', nullable: false)]
    public Asesor $asesor;

    #[ORM\ManyToOne(targetEntity: CierreCaso::class)]
    #[ORM\JoinColumn(name: 'CICA_ID', referencedColumnName: 'CICA_ID', nullable: false)]
    public CierreCaso $cierreCaso;

    #[ORM\Column(name: 'AACC_VOBO', type: 'string', length: 2)]
    public string $vobo;

    #[ORM\Column(name: 'AACC_OBSERVACIONES', type: 'string', length: 1500, nullable: true)]
    public ?string $observaciones = null;

    #[ORM\Column(name: 'AACC_FECHA', type: 'datetime_immutable')]
    public \DateTimeImmutable $fecha;

    #[ORM\Column(name: 'AACC_FIRMA', type: 'blob', nullable: true)]
    public mixed $firma = null;
}
