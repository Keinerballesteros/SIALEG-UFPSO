<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla AREA_DERECHO_ASESOR (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'AREA_DERECHO_ASESOR')]
// Cada asesor se especializa en una única área
#[ORM\UniqueConstraint(name: 'UNIQ_AREA_POR_ASESOR', columns: ['ASES_ID'])]
class AreaDerechoAsesor
{
    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: AreaDerecho::class)]
    #[ORM\JoinColumn(name: 'ARDE_ID', referencedColumnName: 'ARDE_ID', nullable: false)]
    public AreaDerecho $area;

    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: Asesor::class)]
    #[ORM\JoinColumn(name: 'ASES_ID', referencedColumnName: 'ASES_ID', nullable: false)]
    public Asesor $asesor;
}
