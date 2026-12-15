<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla TVM_GRUPO_ETNICO (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'TVM_GRUPO_ETNICO')]
class GrupoEtnico
{
    #[ORM\Id]
    #[ORM\Column(name: 'GRET_ID', type: 'string', length: 3)]
    public string $id;

    #[ORM\Column(name: 'GRET_NOMBRE', type: 'string', length: 50)]
    public string $nombre;
}
