<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla AUDIENCIA (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'AUDIENCIA')]
class Audiencia
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_AUDIENCIA', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'AUDI_ID', type: 'integer')]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Caso::class)]
    #[ORM\JoinColumn(name: 'CASO_RADICADO', referencedColumnName: 'CASO_RADICADO', nullable: false)]
    public Caso $caso;

    #[ORM\ManyToOne(targetEntity: Proceso::class)]
    #[ORM\JoinColumn(name: 'PROC_ID', referencedColumnName: 'PROC_ID', nullable: true)]
    public ?Proceso $proceso = null;

    #[ORM\ManyToOne(targetEntity: TipoAudiencia::class)]
    #[ORM\JoinColumn(name: 'TIAU_ID', referencedColumnName: 'TIAU_ID', nullable: false)]
    public TipoAudiencia $tipo;

    #[ORM\ManyToOne(targetEntity: Practicante::class)]
    #[ORM\JoinColumn(name: 'PRAC_ID', referencedColumnName: 'PRAC_ID', nullable: false)]
    public Practicante $practicante;

    #[ORM\Column(name: 'AUDI_FECHA', type: 'datetime_immutable')]
    public \DateTimeImmutable $fecha;

    #[ORM\Column(name: 'AUDI_LUGAR', type: 'string', length: 300, nullable: true)]
    public ?string $lugar = null;

    #[ORM\Column(name: 'AUDI_DESCRIPCION', type: 'string', length: 500)]
    public string $descripcion;

    #[ORM\Column(name: 'AUDI_ESTADO', type: 'string', length: 15)]
    public string $estado;

    #[ORM\Column(name: 'AUDI_RESULTADO', type: 'string', length: 1500, nullable: true)]
    public ?string $resultado = null;

    // Tipo de audiencia escrito a mano cuando se elige «Otra»
    #[ORM\Column(name: 'AUDI_TIPOOTRO', type: 'string', length: 200, nullable: true)]
    public ?string $tipoOtro = null;

    #[ORM\Column(name: 'AUDI_RECORDATORIO3D', type: 'boolean')]
    public bool $recordatorio3d = false;

    #[ORM\Column(name: 'AUDI_RECORDATORIO1D', type: 'boolean')]
    public bool $recordatorio1d = false;
}
