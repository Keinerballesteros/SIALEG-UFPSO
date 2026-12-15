<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla TVM_POBLACION (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'TVM_POBLACION')]
class Poblacion
{
    #[ORM\Id]
    #[ORM\Column(name: 'POBL_ID', type: 'string', length: 3)]
    public string $id;

    #[ORM\Column(name: 'POBL_NOMBRE', type: 'string', length: 100)]
    public string $nombre;
}
