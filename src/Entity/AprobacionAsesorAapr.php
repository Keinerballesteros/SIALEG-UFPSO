<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla APROBACION_ASESOR_AAPR (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'APROBACION_ASESOR_AAPR')]
class AprobacionAsesorAapr
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_APROBACION_ASESOR_AAPR', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'AAAP_ID', type: 'integer')]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Asesor::class)]
    #[ORM\JoinColumn(name: 'ASES_ID', referencedColumnName: 'ASES_ID', nullable: false)]
    public Asesor $asesor;

    #[ORM\ManyToOne(targetEntity: ActuacionAdicionalProceso::class)]
    #[ORM\JoinColumn(name: 'AAPR_ID', referencedColumnName: 'AAPR_ID', nullable: false)]
    public ActuacionAdicionalProceso $actuacionAdicionalProceso;

    #[ORM\Column(name: 'AAAP_VOBO', type: 'string', length: 2)]
    public string $vobo;

    #[ORM\Column(name: 'AAAP_OBSERVACIONES', type: 'string', length: 1500, nullable: true)]
    public ?string $observaciones = null;

    #[ORM\Column(name: 'AAAP_FECHA', type: 'datetime_immutable')]
    public \DateTimeImmutable $fecha;

    #[ORM\Column(name: 'AAAP_FIRMA', type: 'blob', nullable: true)]
    public mixed $firma = null;
}
