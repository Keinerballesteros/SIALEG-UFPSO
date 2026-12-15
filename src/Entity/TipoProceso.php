<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla TIPO_PROCESO (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'TIPO_PROCESO')]
class TipoProceso
{
    #[ORM\Id]
    #[ORM\Column(name: 'TIPR_ID', type: 'string', length: 3)]
    public string $id;

    #[ORM\Column(name: 'TIPR_DESCRIPCION', type: 'string', length: 100)]
    public string $nombre;
}
