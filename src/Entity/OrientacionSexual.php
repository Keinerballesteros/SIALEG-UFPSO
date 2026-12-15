<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla TVM_ORIENTACION_SEXUAL (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'TVM_ORIENTACION_SEXUAL')]
class OrientacionSexual
{
    #[ORM\Id]
    #[ORM\Column(name: 'ORSE_ID', type: 'string', length: 3)]
    public string $id;

    #[ORM\Column(name: 'ORSE_NOMBRE', type: 'string', length: 50)]
    public string $nombre;
}
