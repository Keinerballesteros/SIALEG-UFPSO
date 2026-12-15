<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla TIPO_REPRESENTANTE (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'TIPO_REPRESENTANTE')]
class TipoRepresentante
{
    #[ORM\Id]
    #[ORM\Column(name: 'TREP_ID', type: 'string', length: 3)]
    public string $id;

    #[ORM\Column(name: 'TREP_NOMBRE', type: 'string', length: 50)]
    public string $nombre;
}
