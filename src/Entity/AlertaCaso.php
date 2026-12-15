<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Exigencia del asesor al practicante: presentar una actuación o un proceso dentro de un plazo
#[ORM\Entity]
#[ORM\Table(name: 'ALERTA_CASO')]
class AlertaCaso
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_ALERTA_CASO', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'ALCA_ID', type: 'integer')]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Caso::class)]
    #[ORM\JoinColumn(name: 'CASO_RADICADO', referencedColumnName: 'CASO_RADICADO', nullable: false)]
    public Caso $caso;

    #[ORM\ManyToOne(targetEntity: Asesor::class)]
    #[ORM\JoinColumn(name: 'ASES_ID', referencedColumnName: 'ASES_ID', nullable: false)]
    public Asesor $asesor;

    // ACTUACION | PROCESO | CUALQUIERA
    #[ORM\Column(name: 'ALCA_TIPO', type: 'string', length: 15)]
    public string $tipo;

    #[ORM\Column(name: 'ALCA_MENSAJE', type: 'string', length: 1500)]
    public string $mensaje;

    #[ORM\Column(name: 'ALCA_DIAS', type: 'integer')]
    public int $dias;

    #[ORM\Column(name: 'ALCA_FECHA', type: 'datetime_immutable')]
    public \DateTimeImmutable $fecha;

    #[ORM\Column(name: 'ALCA_FECHALIMITE', type: 'date_immutable')]
    public \DateTimeImmutable $fechaLimite;

    // ACTIVA | CUMPLIDA | CANCELADA
    #[ORM\Column(name: 'ALCA_ESTADO', type: 'string', length: 15)]
    public string $estado = 'ACTIVA';

    #[ORM\Column(name: 'ALCA_FECHAFIN', type: 'datetime_immutable', nullable: true)]
    public ?\DateTimeImmutable $fechaFin = null;

    #[ORM\Column(name: 'ALCA_RECORDATORIO', type: 'boolean')]
    public bool $recordatorio = false;

    #[ORM\Column(name: 'ALCA_AVISOVENCIDA', type: 'boolean')]
    public bool $avisoVencida = false;
}
