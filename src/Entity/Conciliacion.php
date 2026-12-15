<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla CONCILIACION (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'CONCILIACION')]
class Conciliacion
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_CONCILIACION', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'CONC_ID', type: 'integer')]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Caso::class)]
    #[ORM\JoinColumn(name: 'CASO_RADICADO', referencedColumnName: 'CASO_RADICADO', nullable: false)]
    public Caso $caso;

    #[ORM\ManyToOne(targetEntity: Practicante::class)]
    #[ORM\JoinColumn(name: 'PRAC_ID', referencedColumnName: 'PRAC_ID', nullable: false)]
    public Practicante $practicante;

    #[ORM\Column(name: 'CONC_FECHA', type: 'datetime_immutable')]
    public \DateTimeImmutable $fecha;

    #[ORM\Column(name: 'CONC_DESCRIPCION', type: 'string', length: 1500)]
    public string $descripcion;

    #[ORM\Column(name: 'CONC_RESULTADO', type: 'string', length: 20)]
    public string $resultado;
}
