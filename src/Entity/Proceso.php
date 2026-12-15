<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla PROCESO (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'PROCESO')]
class Proceso
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_PROCESO', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'PROC_ID', type: 'integer')]
    public ?int $id = null;

    // Opcional: a veces todavía no se conoce. No siempre tiene 23 dígitos (tutelas, fiscalía, inspecciones...)
    #[ORM\Column(name: 'PROC_RADICADO', type: 'string', length: 50, nullable: true, unique: true)]
    public ?string $radicado = null;

    #[ORM\ManyToOne(targetEntity: Caso::class)]
    #[ORM\JoinColumn(name: 'CASO_RADICADO', referencedColumnName: 'CASO_RADICADO', nullable: false)]
    public Caso $caso;

    #[ORM\ManyToOne(targetEntity: DespachoJudicial::class)]
    #[ORM\JoinColumn(name: 'DEJU_ID', referencedColumnName: 'DEJU_ID', nullable: true)]
    public ?DespachoJudicial $despacho = null;

    // Despacho que no está en el catálogo (opción «Otro»)
    #[ORM\Column(name: 'PROC_DESPACHOOTRO', type: 'string', length: 500, nullable: true)]
    public ?string $despachoOtro = null;

    // Tipo de proceso escrito a mano cuando se elige «Otro»
    #[ORM\Column(name: 'PROC_TIPOOTRO', type: 'string', length: 100, nullable: true)]
    public ?string $tipoOtro = null;

    #[ORM\ManyToOne(targetEntity: TipoProceso::class)]
    #[ORM\JoinColumn(name: 'TIPR_ID', referencedColumnName: 'TIPR_ID', nullable: false)]
    public TipoProceso $tipo;

    #[ORM\Column(name: 'PROC_FECHAINICIO', type: 'date_immutable')]
    public \DateTimeImmutable $fechaInicio;

    // Sin uso: el proceso ya no pasa por revisión del asesor (lo revisa al firmar las actuaciones que lo mencionan)
    #[ORM\Column(name: 'PROC_ESTADO', type: 'string', length: 15, options: ['default' => 'PENDIENTE'])]
    public string $estado = 'PENDIENTE';

    #[ORM\Column(name: 'PROC_OBSERVACIONES', type: 'string', length: 1500, nullable: true)]
    public ?string $observaciones = null;

    #[ORM\Column(name: 'PROC_FECHAREVISION', type: 'datetime_immutable', nullable: true)]
    public ?\DateTimeImmutable $fechaRevision = null;

    #[ORM\ManyToOne(targetEntity: Asesor::class)]
    #[ORM\JoinColumn(name: 'ASES_ID', referencedColumnName: 'ASES_ID', nullable: true)]
    public ?Asesor $asesor = null;
}
