<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla ACTUACION_ADICIONAL_PROCESO (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'ACTUACION_ADICIONAL_PROCESO')]
class ActuacionAdicionalProceso
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_ACTUACION_ADICIONAL_PROCESO', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'AAPR_ID', type: 'integer')]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Caso::class)]
    #[ORM\JoinColumn(name: 'CASO_RADICADO', referencedColumnName: 'CASO_RADICADO', nullable: false)]
    public Caso $caso;

    #[ORM\ManyToOne(targetEntity: Proceso::class)]
    #[ORM\JoinColumn(name: 'PROC_ID', referencedColumnName: 'PROC_ID', nullable: true)]
    public ?Proceso $proceso = null;

    #[ORM\ManyToOne(targetEntity: Practicante::class)]
    #[ORM\JoinColumn(name: 'PRAC_ID', referencedColumnName: 'PRAC_ID', nullable: false)]
    public Practicante $practicante;

    #[ORM\Column(name: 'AAPR_FECHA', type: 'date_immutable')]
    public \DateTimeImmutable $fecha;

    #[ORM\Column(name: 'AAPR_DESCRIPCION', type: 'string', length: 1500)]
    public string $descripcion;

    // Texto que verá el usuario en la consulta pública cuando el asesor apruebe la actuación
    #[ORM\Column(name: 'AAPR_INFOUSUARIO', type: 'string', length: 1000, nullable: true)]
    public ?string $infoUsuario = null;

    #[ORM\Column(name: 'AAPR_ESTADO', type: 'string', length: 15)]
    public string $estado;

    #[ORM\Column(name: 'AAPR_FECHAREGI', type: 'datetime_immutable')]
    public \DateTimeImmutable $fechaRegistro;
}
