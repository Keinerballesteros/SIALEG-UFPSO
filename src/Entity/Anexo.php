<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla ANEXO (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'ANEXO')]
class Anexo
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_ANEXO', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'ANEX_ID', type: 'integer')]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Caso::class)]
    #[ORM\JoinColumn(name: 'CASO_RADICADO', referencedColumnName: 'CASO_RADICADO', nullable: true)]
    public ?Caso $caso = null;

    #[ORM\ManyToOne(targetEntity: Solicitante::class)]
    #[ORM\JoinColumn(name: 'SOLI_ID', referencedColumnName: 'SOLI_ID', nullable: true)]
    public ?Solicitante $solicitante = null;

    #[ORM\ManyToOne(targetEntity: Proceso::class)]
    #[ORM\JoinColumn(name: 'PROC_ID', referencedColumnName: 'PROC_ID', nullable: true)]
    public ?Proceso $proceso = null;

    #[ORM\ManyToOne(targetEntity: Audiencia::class)]
    #[ORM\JoinColumn(name: 'AUDI_ID', referencedColumnName: 'AUDI_ID', nullable: true)]
    public ?Audiencia $audiencia = null;

    #[ORM\ManyToOne(targetEntity: Conciliacion::class)]
    #[ORM\JoinColumn(name: 'CONC_ID', referencedColumnName: 'CONC_ID', nullable: true)]
    public ?Conciliacion $conciliacion = null;

    #[ORM\ManyToOne(targetEntity: ActuacionAdicionalProceso::class)]
    #[ORM\JoinColumn(name: 'AAPR_ID', referencedColumnName: 'AAPR_ID', nullable: true)]
    public ?ActuacionAdicionalProceso $actuacion = null;

    #[ORM\ManyToOne(targetEntity: CierreCaso::class)]
    #[ORM\JoinColumn(name: 'CICA_ID', referencedColumnName: 'CICA_ID', nullable: true)]
    public ?CierreCaso $cierre = null;

    #[ORM\Column(name: 'ANEX_TIPO', type: 'string', length: 25)]
    public string $tipo;

    #[ORM\Column(name: 'ANEX_DESCRIPCION', type: 'string', length: 500)]
    public string $descripcion;

    #[ORM\Column(name: 'ANEX_NOMBREARCHIVO', type: 'string', length: 255)]
    public string $nombreArchivo;

    #[ORM\Column(name: 'ANEX_MIME', type: 'string', length: 100)]
    public string $mime;

    #[ORM\Column(name: 'ANEX_TAMANO', type: 'integer')]
    public int $tamano;

    #[ORM\Column(name: 'ANEX_ARCHIVO', type: 'blob')]
    public mixed $archivo = null;

    #[ORM\Column(name: 'ANEX_FECHAREGI', type: 'datetime_immutable')]
    public \DateTimeImmutable $fechaRegistro;

    #[ORM\Column(name: 'ANEX_SUBIDOPOR', type: 'string', length: 7)]
    public string $subidoPor;

    // Papelera: los anexos eliminados no se borran, quedan como respaldo y se pueden restaurar
    #[ORM\Column(name: 'ANEX_ELIMINADO', type: 'boolean', options: ['default' => 0])]
    public bool $eliminado = false;

    #[ORM\Column(name: 'ANEX_FECHAELIMINACION', type: 'datetime_immutable', nullable: true)]
    public ?\DateTimeImmutable $fechaEliminacion = null;

    #[ORM\Column(name: 'ANEX_ELIMINADOPOR', type: 'string', length: 7, nullable: true)]
    public ?string $eliminadoPor = null;
}
