<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla CAMBIO_AREA_CASO (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'CAMBIO_AREA_CASO')]
class CambioAreaCaso
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_CAMBIO_AREA_CASO', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'CAAC_ID', type: 'integer')]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Caso::class)]
    #[ORM\JoinColumn(name: 'CASO_RADICADO', referencedColumnName: 'CASO_RADICADO', nullable: false)]
    public Caso $caso;

    #[ORM\ManyToOne(targetEntity: AreaDerecho::class)]
    #[ORM\JoinColumn(name: 'ARDE_IDORIGEN', referencedColumnName: 'ARDE_ID', nullable: false)]
    public AreaDerecho $areaOrigen;

    #[ORM\ManyToOne(targetEntity: AreaDerecho::class)]
    #[ORM\JoinColumn(name: 'ARDE_IDDESTINO', referencedColumnName: 'ARDE_ID', nullable: false)]
    public AreaDerecho $areaDestino;

    #[ORM\ManyToOne(targetEntity: Coordinador::class)]
    #[ORM\JoinColumn(name: 'COOR_ID', referencedColumnName: 'COOR_ID', nullable: true)]
    public ?Coordinador $coordinador = null;

    // Practicante que solicitó el cambio (null si lo hizo directamente la dirección)
    #[ORM\ManyToOne(targetEntity: Practicante::class)]
    #[ORM\JoinColumn(name: 'PRAC_ID', referencedColumnName: 'PRAC_ID', nullable: true)]
    public ?Practicante $practicante = null;

    // Asesor de la nueva área que asignó la dirección al aprobar
    #[ORM\ManyToOne(targetEntity: Asesor::class)]
    #[ORM\JoinColumn(name: 'ASES_ID', referencedColumnName: 'ASES_ID', nullable: true)]
    public ?Asesor $asesor = null;

    // Fecha de la solicitud
    #[ORM\Column(name: 'CAAC_FECHA', type: 'datetime_immutable')]
    public \DateTimeImmutable $fecha;

    #[ORM\Column(name: 'CAAC_MOTIVO', type: 'string', length: 1500)]
    public string $motivo;

    // PENDIENTE | APROBADO | RECHAZADO
    #[ORM\Column(name: 'CAAC_ESTADO', type: 'string', length: 15, options: ['default' => 'PENDIENTE'])]
    public string $estado = 'PENDIENTE';

    #[ORM\Column(name: 'CAAC_FECHARESPUESTA', type: 'datetime_immutable', nullable: true)]
    public ?\DateTimeImmutable $fechaRespuesta = null;

    // Respuesta de la dirección (obligatoria si se rechaza)
    #[ORM\Column(name: 'CAAC_OBSERVACIONES', type: 'string', length: 1500, nullable: true)]
    public ?string $observaciones = null;
}
