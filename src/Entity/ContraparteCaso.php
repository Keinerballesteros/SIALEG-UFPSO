<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla CONTRAPARTE_CASO (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'CONTRAPARTE_CASO')]
class ContraparteCaso
{
    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: Contraparte::class)]
    #[ORM\JoinColumn(name: 'CONT_ID', referencedColumnName: 'CONT_ID', nullable: false)]
    public Contraparte $contraparte;

    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: Caso::class)]
    #[ORM\JoinColumn(name: 'CASO_RADICADO', referencedColumnName: 'CASO_RADICADO', nullable: false)]
    public Caso $caso;
}
