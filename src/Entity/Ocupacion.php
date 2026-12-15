<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla OCUPACION (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'OCUPACION')]
class Ocupacion
{
    #[ORM\Id]
    #[ORM\Column(name: 'OCUP_ID', type: 'string', length: 3)]
    public string $id;

    #[ORM\Column(name: 'OCUP_NOMBRE', type: 'string', length: 50)]
    public string $nombre;
}
