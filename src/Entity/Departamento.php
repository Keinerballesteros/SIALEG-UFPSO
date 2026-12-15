<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla TVM_DEPARTAMENTO (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'TVM_DEPARTAMENTO')]
class Departamento
{
    #[ORM\Id]
    #[ORM\Column(name: 'DEPA_ID', type: 'string', length: 3)]
    public string $id;

    #[ORM\Column(name: 'DEPA_NOMBRE', type: 'string', length: 50)]
    public string $nombre;

    #[ORM\ManyToOne(targetEntity: Pais::class)]
    #[ORM\JoinColumn(name: 'PAIS_ID', referencedColumnName: 'PAIS_ID', nullable: false)]
    public Pais $pais;
}
