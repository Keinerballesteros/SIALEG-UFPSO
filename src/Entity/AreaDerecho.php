<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla AREA_DERECHO (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'AREA_DERECHO')]
class AreaDerecho
{
    #[ORM\Id]
    #[ORM\Column(name: 'ARDE_ID', type: 'string', length: 3)]
    public string $id;

    #[ORM\Column(name: 'ARDE_NOMBRE', type: 'string', length: 50)]
    public string $nombre;
}
