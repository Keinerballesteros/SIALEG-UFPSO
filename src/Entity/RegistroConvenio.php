<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Observaciones, alertas y actas del coordinador de convenio sobre los estudiantes con práctica externa
#[ORM\Entity]
#[ORM\Table(name: 'REGISTRO_CONVENIO')]
class RegistroConvenio
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_REGISTRO_CONVENIO', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'RECO_ID', type: 'integer')]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: CoordinadorConvenio::class)]
    #[ORM\JoinColumn(name: 'COCO_ID', referencedColumnName: 'COCO_ID', nullable: false)]
    public CoordinadorConvenio $coordinador;

    #[ORM\ManyToOne(targetEntity: Practicante::class)]
    #[ORM\JoinColumn(name: 'PRAC_ID', referencedColumnName: 'PRAC_ID', nullable: false)]
    public Practicante $practicante;

    // OBSERVACION | ALERTA | ACTA
    #[ORM\Column(name: 'RECO_TIPO', type: 'string', length: 15)]
    public string $tipo;

    // Número del acta radicada (ACV-AAAA-0001)
    #[ORM\Column(name: 'RECO_RADICADO', type: 'string', length: 20, nullable: true, unique: true)]
    public ?string $radicado = null;

    #[ORM\Column(name: 'RECO_ASUNTO', type: 'string', length: 200)]
    public string $asunto;

    #[ORM\Column(name: 'RECO_DETALLE', type: 'string', length: 3000, nullable: true)]
    public ?string $detalle = null;

    #[ORM\Column(name: 'RECO_FECHA', type: 'datetime_immutable')]
    public \DateTimeImmutable $fecha;
}
