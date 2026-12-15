<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla CIERRE_CASO (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'CIERRE_CASO')]
class CierreCaso
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_CIERRE_CASO', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'CICA_ID', type: 'integer')]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Caso::class)]
    #[ORM\JoinColumn(name: 'CASO_RADICADO', referencedColumnName: 'CASO_RADICADO', nullable: false)]
    public Caso $caso;

    #[ORM\ManyToOne(targetEntity: Practicante::class)]
    #[ORM\JoinColumn(name: 'PRAC_ID', referencedColumnName: 'PRAC_ID', nullable: false)]
    public Practicante $practicante;

    #[ORM\Column(name: 'CICA_FECHA', type: 'datetime_immutable')]
    public \DateTimeImmutable $fecha;

    #[ORM\Column(name: 'CICA_CONCEPTOPRAC', type: 'string', length: 1500)]
    public string $conceptoPracticante;

    #[ORM\Column(name: 'CICA_MEDIONOTIFICACION', type: 'string', length: 100)]
    public string $medioNotificacion;

    #[ORM\Column(name: 'CICA_FECHAAVISO', type: 'date_immutable')]
    public \DateTimeImmutable $fechaAviso;

    #[ORM\Column(name: 'CICA_DEVOLUCIONDOCS', type: 'string', length: 2)]
    public string $devolucionDocumentos;

    #[ORM\Column(name: 'CICA_FECHADEVOLUCION', type: 'date_immutable', nullable: true)]
    public ?\DateTimeImmutable $fechaDevolucion = null;

    #[ORM\Column(name: 'CICA_DOCSDEVUELTOS', type: 'string', length: 1000, nullable: true)]
    public ?string $documentosDevueltos = null;

    #[ORM\Column(name: 'CICA_RAZONESNODEVOLUCION', type: 'string', length: 1000, nullable: true)]
    public ?string $razonesNoDevolucion = null;

    #[ORM\Column(name: 'CICA_CONSTANCIAUSUARIO', type: 'string', length: 300, nullable: true)]
    public ?string $constanciaUsuario = null;

    #[ORM\Column(name: 'CICA_FIRMAUSUARIO', type: 'blob', nullable: true)]
    public mixed $firmaUsuario = null;

    #[ORM\Column(name: 'CICA_ESTADO', type: 'string', length: 25)]
    public string $estado;

    #[ORM\Column(name: 'CICA_ARCHIVO', type: 'blob', nullable: true)]
    public mixed $archivo = null;
}
