<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla ENTREVISTA_VBG (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'ENTREVISTA_VBG')]
class EntrevistaVbg
{
    #[ORM\Id]
    #[ORM\OneToOne(targetEntity: ActaRepartoEntrevista::class)]
    #[ORM\JoinColumn(name: 'ACRE_RADICADO', referencedColumnName: 'ACRE_RADICADO', nullable: false)]
    public ActaRepartoEntrevista $acta;

    #[ORM\Column(name: 'ENVB_HECHOS', type: 'string', length: 2000, nullable: true)]
    public ?string $hechos = null;

    #[ORM\Column(name: 'ENVB_FECHAHECHO', type: 'string', length: 100, nullable: true)]
    public ?string $fechaHecho = null;

    #[ORM\Column(name: 'ENVB_PRIMERAVEZ', type: 'string', length: 500, nullable: true)]
    public ?string $primeraVez = null;

    #[ORM\Column(name: 'ENVB_FRECUENCIA', type: 'string', length: 500, nullable: true)]
    public ?string $frecuencia = null;

    #[ORM\Column(name: 'ENVB_CONTACTOAGRESOR', type: 'string', length: 500, nullable: true)]
    public ?string $contactoAgresor = null;

    #[ORM\Column(name: 'ENVB_IDENTIDADAGRESOR', type: 'string', length: 1000, nullable: true)]
    public ?string $identidadAgresor = null;

    #[ORM\Column(name: 'ENVB_RELACIONAGRESOR', type: 'string', length: 500, nullable: true)]
    public ?string $relacionAgresor = null;

    #[ORM\Column(name: 'ENVB_VIVECONAGRESOR', type: 'string', length: 500, nullable: true)]
    public ?string $viveConAgresor = null;

    #[ORM\Column(name: 'ENVB_ANTECEDENTES', type: 'string', length: 1000, nullable: true)]
    public ?string $antecedentes = null;

    #[ORM\Column(name: 'ENVB_DENUNCIA', type: 'string', length: 1000, nullable: true)]
    public ?string $denuncia = null;

    #[ORM\Column(name: 'ENVB_ACOMPANAMIENTO', type: 'string', length: 500, nullable: true)]
    public ?string $acompanamiento = null;

    #[ORM\Column(name: 'ENVB_ATENCIONMEDICA', type: 'string', length: 500, nullable: true)]
    public ?string $atencionMedica = null;

    #[ORM\Column(name: 'ENVB_REDAPOYO', type: 'string', length: 500, nullable: true)]
    public ?string $redApoyo = null;
}
