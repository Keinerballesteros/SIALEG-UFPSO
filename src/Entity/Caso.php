<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla CASO (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'CASO')]
class Caso
{
    #[ORM\Id]
    #[ORM\Column(name: 'CASO_RADICADO', type: 'string', length: 20)]
    public string $id;

    #[ORM\OneToOne(targetEntity: ActaRepartoEntrevista::class)]
    #[ORM\JoinColumn(name: 'ACRE_RADICADO', referencedColumnName: 'ACRE_RADICADO', nullable: false)]
    public ActaRepartoEntrevista $acta;

    #[ORM\ManyToOne(targetEntity: AreaDerecho::class)]
    #[ORM\JoinColumn(name: 'ARDE_ID', referencedColumnName: 'ARDE_ID', nullable: false)]
    public AreaDerecho $area;

    #[ORM\Column(name: 'CASO_ESTADO', type: 'string', length: 25)]
    public string $estado;

    #[ORM\Column(name: 'CASO_FECHAREGI', type: 'datetime_immutable')]
    public \DateTimeImmutable $fechaRegistro;

    #[ORM\Column(name: 'CASO_PRETENSIONES', type: 'string', length: 4000)]
    public string $pretensiones;

    #[ORM\Column(name: 'CASO_HECHOS', type: 'string', length: 4000, nullable: true)]
    public ?string $hechos = null;

    #[ORM\Column(name: 'CASO_CUANTIA', type: 'decimal', precision: 15, scale: 2, nullable: true)]
    public ?string $cuantia = null;

    #[ORM\Column(name: 'CASO_PROBLEMAJURI', type: 'string', length: 4000, nullable: true)]
    public ?string $problemaJuridico = null;

    #[ORM\Column(name: 'CASO_CONCEPTOPRAC', type: 'string', length: 4000)]
    public string $conceptoPracticante;

    #[ORM\Column(name: 'CASO_REQPROCEDIBILIDAD', type: 'string', length: 2, nullable: true)]
    public ?string $requisitoProcedibilidad = null;

    #[ORM\Column(name: 'CASO_CONCILIABLE', type: 'string', length: 2, nullable: true)]
    public ?string $conciliable = null;

    #[ORM\Column(name: 'CASO_PROCEDENTEATEN', type: 'string', length: 2, nullable: true)]
    public ?string $procedenteAtencion = null;

    #[ORM\Column(name: 'CASO_FECHACIERRE', type: 'datetime_immutable', nullable: true)]
    public ?\DateTimeImmutable $fechaCierre = null;
}
