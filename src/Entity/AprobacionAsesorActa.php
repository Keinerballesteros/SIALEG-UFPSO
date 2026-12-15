<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla APROBACION_ASESOR_ACTA (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'APROBACION_ASESOR_ACTA')]
class AprobacionAsesorActa
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_APROBACION_ASESOR_ACTA', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'AASA_ID', type: 'integer')]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Asesor::class)]
    #[ORM\JoinColumn(name: 'ASES_ID', referencedColumnName: 'ASES_ID', nullable: false)]
    public Asesor $asesor;

    #[ORM\ManyToOne(targetEntity: ActaRepartoEntrevista::class)]
    #[ORM\JoinColumn(name: 'ACRE_RADICADO', referencedColumnName: 'ACRE_RADICADO', nullable: false)]
    public ActaRepartoEntrevista $actaRepartoEntrevista;

    #[ORM\Column(name: 'AASA_VOBO', type: 'string', length: 2)]
    public string $vobo;

    #[ORM\Column(name: 'AASA_OBSERVACIONES', type: 'string', length: 1500, nullable: true)]
    public ?string $observaciones = null;

    #[ORM\Column(name: 'AASA_FECHA', type: 'datetime_immutable')]
    public \DateTimeImmutable $fecha;

    #[ORM\Column(name: 'AASA_FIRMA', type: 'blob', nullable: true)]
    public mixed $firma = null;
}
