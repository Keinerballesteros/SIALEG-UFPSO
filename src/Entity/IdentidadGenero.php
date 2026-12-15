<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla TVM_IDENTIDAD_GENERO (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'TVM_IDENTIDAD_GENERO')]
class IdentidadGenero
{
    #[ORM\Id]
    #[ORM\Column(name: 'IDGE_ID', type: 'string', length: 3)]
    public string $id;

    #[ORM\Column(name: 'IDGE_NOMBRE', type: 'string', length: 50)]
    public string $nombre;
}
