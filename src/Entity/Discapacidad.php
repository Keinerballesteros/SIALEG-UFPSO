<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla TVM_DISCAPACIDAD (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'TVM_DISCAPACIDAD')]
class Discapacidad
{
    #[ORM\Id]
    #[ORM\Column(name: 'DISC_ID', type: 'string', length: 3)]
    public string $id;

    #[ORM\Column(name: 'DISC_NOMBRE', type: 'string', length: 50)]
    public string $nombre;
}
