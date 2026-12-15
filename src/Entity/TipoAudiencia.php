<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla TIPO_AUDIENCIA (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'TIPO_AUDIENCIA')]
class TipoAudiencia
{
    #[ORM\Id]
    #[ORM\Column(name: 'TIAU_ID', type: 'string', length: 3)]
    public string $id;

    #[ORM\Column(name: 'TIAU_DESCRIPCION', type: 'string', length: 500)]
    public string $nombre;
}
