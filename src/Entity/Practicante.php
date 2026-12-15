<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla PRACTICANTE (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'PRACTICANTE')]
class Practicante
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_PRACTICANTE', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'PRAC_ID', type: 'integer')]
    public ?int $id = null;

    #[ORM\Column(name: 'UECP_CODIGOUNI', type: 'string', length: 7, unique: true)]
    public string $codigoUni;

    #[ORM\Column(name: 'PRAC_ACTIVO', type: 'boolean')]
    public bool $activo = false;

    #[ORM\Column(name: 'PRAC_FECHAINICIO', type: 'date_immutable')]
    public \DateTimeImmutable $fechaInicio;

    #[ORM\Column(name: 'PRAC_FECHAFIN', type: 'date_immutable', nullable: true)]
    public ?\DateTimeImmutable $fechaFin = null;

    // Realiza la práctica en otro lugar (convenio): lo sigue el coordinador de convenio
    #[ORM\Column(name: 'PRAC_EXTERNO', type: 'boolean', options: ['default' => 0])]
    public bool $externo = false;

    #[ORM\Column(name: 'PRAC_LUGAREXTERNO', type: 'string', length: 300, nullable: true)]
    public ?string $lugarExterno = null;
}
