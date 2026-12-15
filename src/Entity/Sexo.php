<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla TVM_SEXO (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'TVM_SEXO')]
class Sexo
{
    #[ORM\Id]
    #[ORM\Column(name: 'SEXO_ID', type: 'string', length: 3)]
    public string $id;

    #[ORM\Column(name: 'SEXO_NOMBRE', type: 'string', length: 50)]
    public string $nombre;
}
