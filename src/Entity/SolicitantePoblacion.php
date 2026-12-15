<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla SOLICITANTE_POBLACION (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'SOLICITANTE_POBLACION')]
class SolicitantePoblacion
{
    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: Solicitante::class)]
    #[ORM\JoinColumn(name: 'SOLI_ID', referencedColumnName: 'SOLI_ID', nullable: false)]
    public Solicitante $solicitante;

    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: Poblacion::class)]
    #[ORM\JoinColumn(name: 'POBL_ID', referencedColumnName: 'POBL_ID', nullable: false)]
    public Poblacion $poblacion;
}
