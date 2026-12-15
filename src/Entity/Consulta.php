<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla CONSULTA (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'CONSULTA')]
class Consulta
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_CONSULTA', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'CONS_ID', type: 'integer')]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Solicitante::class)]
    #[ORM\JoinColumn(name: 'SOLI_ID', referencedColumnName: 'SOLI_ID', nullable: false)]
    public Solicitante $solicitante;

    #[ORM\ManyToOne(targetEntity: Practicante::class)]
    #[ORM\JoinColumn(name: 'PRAC_ID', referencedColumnName: 'PRAC_ID', nullable: false)]
    public Practicante $practicante;

    #[ORM\ManyToOne(targetEntity: AreaDerecho::class)]
    #[ORM\JoinColumn(name: 'ARDE_ID', referencedColumnName: 'ARDE_ID', nullable: true)]
    public ?AreaDerecho $area = null;

    #[ORM\Column(name: 'CONS_FECHAREGI', type: 'datetime_immutable')]
    public \DateTimeImmutable $fechaRegistro;

    #[ORM\Column(name: 'CONS_DESCRIPCION', type: 'string', length: 1500)]
    public string $descripcion;

    #[ORM\Column(name: 'CONS_ORIENTACION', type: 'string', length: 1500, nullable: true)]
    public ?string $orientacion = null;

    #[ORM\Column(name: 'CONS_MOTIVONOATENCION', type: 'string', length: 500, nullable: true)]
    public ?string $motivoNoAtencion = null;

    // REVISION_DIRECTOR → (REVISION_ASESOR) → APROBADA, o DEVUELTA al estudiante
    #[ORM\Column(name: 'CONS_ESTADO', type: 'string', length: 20, options: ['default' => 'REVISION_DIRECTOR'])]
    public string $estado = 'REVISION_DIRECTOR';

    #[ORM\ManyToOne(targetEntity: Coordinador::class)]
    #[ORM\JoinColumn(name: 'COOR_ID', referencedColumnName: 'COOR_ID', nullable: true)]
    public ?Coordinador $director = null;

    #[ORM\Column(name: 'CONS_OBSDIRECTOR', type: 'string', length: 1500, nullable: true)]
    public ?string $observacionesDirector = null;

    #[ORM\Column(name: 'CONS_FECHADIRECTOR', type: 'datetime_immutable', nullable: true)]
    public ?\DateTimeImmutable $fechaDirector = null;

    // Asesor designado por la dirección (solo si la consulta lo necesita)
    #[ORM\ManyToOne(targetEntity: Asesor::class)]
    #[ORM\JoinColumn(name: 'ASES_ID', referencedColumnName: 'ASES_ID', nullable: true)]
    public ?Asesor $asesor = null;

    #[ORM\Column(name: 'CONS_OBSASESOR', type: 'string', length: 1500, nullable: true)]
    public ?string $observacionesAsesor = null;

    #[ORM\Column(name: 'CONS_FECHAASESOR', type: 'datetime_immutable', nullable: true)]
    public ?\DateTimeImmutable $fechaAsesor = null;

    #[ORM\Column(name: 'CONS_FIRMAASESOR', type: 'blob', nullable: true)]
    public mixed $firmaAsesor = null;

    // DIRECTOR | ASESOR: quién la devolvió (a quien vuelve cuando el estudiante la corrige)
    #[ORM\Column(name: 'CONS_DEVUELTAPOR', type: 'string', length: 10, nullable: true)]
    public ?string $devueltaPor = null;
}
