<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla TVM_PAIS (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'TVM_PAIS')]
class Pais
{
    #[ORM\Id]
    #[ORM\Column(name: 'PAIS_ID', type: 'string', length: 3)]
    public string $id;

    #[ORM\Column(name: 'PAIS_NOMBRE', type: 'string', length: 50)]
    public string $nombre;
}
