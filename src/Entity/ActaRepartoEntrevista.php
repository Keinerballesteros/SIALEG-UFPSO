<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla ACTA_REPARTO_ENTREVISTA (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'ACTA_REPARTO_ENTREVISTA')]
class ActaRepartoEntrevista
{
    #[ORM\Id]
    #[ORM\Column(name: 'ACRE_RADICADO', type: 'string', length: 20)]
    public string $id;

    #[ORM\ManyToOne(targetEntity: Practicante::class)]
    #[ORM\JoinColumn(name: 'PRAC_ID', referencedColumnName: 'PRAC_ID', nullable: false)]
    public Practicante $practicante;

    #[ORM\ManyToOne(targetEntity: AreaDerecho::class)]
    #[ORM\JoinColumn(name: 'ARDE_ID', referencedColumnName: 'ARDE_ID', nullable: false)]
    public AreaDerecho $area;

    #[ORM\ManyToOne(targetEntity: Solicitante::class)]
    #[ORM\JoinColumn(name: 'SOLI_ID', referencedColumnName: 'SOLI_ID', nullable: false)]
    public Solicitante $solicitante;

    #[ORM\Column(name: 'ACRE_FECHAREGI', type: 'datetime_immutable')]
    public \DateTimeImmutable $fechaRegistro;

    #[ORM\Column(name: 'ACRE_ESVBG', type: 'string', length: 2)]
    public string $esVbg;

    #[ORM\Column(name: 'ACRE_ORIENTACION', type: 'string', length: 2000, nullable: true)]
    public ?string $orientacion = null;

    #[ORM\Column(name: 'ACRE_PRUEBAS', type: 'string', length: 2000, nullable: true)]
    public ?string $pruebas = null;

    #[ORM\Column(name: 'ACRE_AUTDATOS', type: 'string', length: 2, nullable: true)]
    public ?string $autDatos = null;

    #[ORM\Column(name: 'ACRE_AUTUNIVERSIDAD', type: 'string', length: 2, nullable: true)]
    public ?string $autUniversidad = null;

    #[ORM\Column(name: 'ACRE_AUTCOMUNICACION', type: 'string', length: 2, nullable: true)]
    public ?string $autComunicacion = null;

    #[ORM\Column(name: 'ACRE_AUTINFOCASO', type: 'string', length: 2, nullable: true)]
    public ?string $autInfoCaso = null;

    #[ORM\Column(name: 'ACRE_FIRMASOLICITANTE', type: 'blob', nullable: true)]
    public mixed $firmaSolicitante = null;

    #[ORM\Column(name: 'ACRE_FIRMAPRACTICANTE', type: 'blob', nullable: true)]
    public mixed $firmaPracticante = null;

    #[ORM\Column(name: 'ACRE_FECHAENVIO', type: 'datetime_immutable', nullable: true)]
    public ?\DateTimeImmutable $fechaEnvio = null;

    #[ORM\Column(name: 'ACRE_ARCHIVO', type: 'blob', nullable: true)]
    public mixed $archivo = null;
}
