<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla TVM_CONDICION_SOCIAL (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'TVM_CONDICION_SOCIAL')]
class CondicionSocial
{
    #[ORM\Id]
    #[ORM\Column(name: 'COSO_ID', type: 'string', length: 3)]
    public string $id;

    #[ORM\Column(name: 'COSO_NOMBRE', type: 'string', length: 50)]
    public string $nombre;
}
