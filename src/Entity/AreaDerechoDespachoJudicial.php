<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla AREA_DERECHO_DESPACHO_JUDICIAL (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'AREA_DERECHO_DESPACHO_JUDICIAL')]
class AreaDerechoDespachoJudicial
{
    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: AreaDerecho::class)]
    #[ORM\JoinColumn(name: 'ARDE_ID', referencedColumnName: 'ARDE_ID', nullable: false)]
    public AreaDerecho $area;

    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: DespachoJudicial::class)]
    #[ORM\JoinColumn(name: 'DEJU_ID', referencedColumnName: 'DEJU_ID', nullable: false)]
    public DespachoJudicial $despacho;
}
