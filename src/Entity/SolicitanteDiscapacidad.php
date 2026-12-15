<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla SOLICITANTE_DISCAPACIDAD (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'SOLICITANTE_DISCAPACIDAD')]
class SolicitanteDiscapacidad
{
    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: Solicitante::class)]
    #[ORM\JoinColumn(name: 'SOLI_ID', referencedColumnName: 'SOLI_ID', nullable: false)]
    public Solicitante $solicitante;

    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: Discapacidad::class)]
    #[ORM\JoinColumn(name: 'DISC_ID', referencedColumnName: 'DISC_ID', nullable: false)]
    public Discapacidad $discapacidad;
}
