<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla TVM_MUNICIPIO (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'TVM_MUNICIPIO')]
class Municipio
{
    #[ORM\Id]
    #[ORM\Column(name: 'MUNI_ID', type: 'string', length: 5)]
    public string $id;

    #[ORM\Column(name: 'MUNI_NOMBRE', type: 'string', length: 50)]
    public string $nombre;

    #[ORM\ManyToOne(targetEntity: Departamento::class)]
    #[ORM\JoinColumn(name: 'DEPA_ID', referencedColumnName: 'DEPA_ID', nullable: false)]
    public Departamento $departamento;
}
