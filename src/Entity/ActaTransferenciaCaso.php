<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla ACTA_TRANSFERENCIA_CASO (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'ACTA_TRANSFERENCIA_CASO')]
class ActaTransferenciaCaso
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_ACTA_TRANSFERENCIA_CASO', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'ACTC_ID', type: 'integer')]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Caso::class)]
    #[ORM\JoinColumn(name: 'CASO_RADICADO', referencedColumnName: 'CASO_RADICADO', nullable: false)]
    public Caso $caso;

    #[ORM\ManyToOne(targetEntity: Practicante::class)]
    #[ORM\JoinColumn(name: 'PRAC_IDORIGEN', referencedColumnName: 'PRAC_ID', nullable: false)]
    public Practicante $practicanteOrigen;

    #[ORM\ManyToOne(targetEntity: Practicante::class)]
    #[ORM\JoinColumn(name: 'PRAC_IDDESTINO', referencedColumnName: 'PRAC_ID', nullable: false)]
    public Practicante $practicanteDestino;

    #[ORM\ManyToOne(targetEntity: Coordinador::class)]
    #[ORM\JoinColumn(name: 'COOR_ID', referencedColumnName: 'COOR_ID', nullable: false)]
    public Coordinador $coordinador;

    #[ORM\Column(name: 'ACTC_FECHA', type: 'datetime_immutable')]
    public \DateTimeImmutable $fecha;

    // SUSTITUCION | REASIGNACION | OTRO (las transferencias antiguas no lo tienen)
    #[ORM\Column(name: 'ACTC_TIPO', type: 'string', length: 15, nullable: true)]
    public ?string $tipo = null;

    #[ORM\Column(name: 'ACTC_TIPOOTRO', type: 'string', length: 100, nullable: true)]
    public ?string $tipoOtro = null;

    #[ORM\Column(name: 'ACTC_OBSERVACIONES', type: 'string', length: 1500)]
    public string $observaciones;

    #[ORM\Column(name: 'ACTC_DOCUMENTO', type: 'blob', nullable: true)]
    public mixed $documento = null;
}
