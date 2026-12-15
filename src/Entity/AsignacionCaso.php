<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla ASIGNACION_CASO (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'ASIGNACION_CASO')]
class AsignacionCaso
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_ASIGNACION_CASO', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'ASCA_ID', type: 'integer')]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Caso::class)]
    #[ORM\JoinColumn(name: 'CASO_RADICADO', referencedColumnName: 'CASO_RADICADO', nullable: false)]
    public Caso $caso;

    #[ORM\ManyToOne(targetEntity: Practicante::class)]
    #[ORM\JoinColumn(name: 'PRAC_ID', referencedColumnName: 'PRAC_ID', nullable: false)]
    public Practicante $practicante;

    #[ORM\ManyToOne(targetEntity: Asesor::class)]
    #[ORM\JoinColumn(name: 'ASES_ID', referencedColumnName: 'ASES_ID', nullable: false)]
    public Asesor $asesor;

    #[ORM\ManyToOne(targetEntity: Coordinador::class)]
    #[ORM\JoinColumn(name: 'COOR_ID', referencedColumnName: 'COOR_ID', nullable: false)]
    public Coordinador $coordinador;

    #[ORM\Column(name: 'ASCA_FECHA', type: 'datetime_immutable')]
    public \DateTimeImmutable $fecha;

    #[ORM\Column(name: 'ASCA_ACTIVA', type: 'boolean')]
    public bool $activa = false;

    #[ORM\Column(name: 'ASCA_MOTIVO', type: 'string', length: 20)]
    public string $motivo;
}
