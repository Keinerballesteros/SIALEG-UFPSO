<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla TVM_ESTADO_CIVIL (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'TVM_ESTADO_CIVIL')]
class EstadoCivil
{
    #[ORM\Id]
    #[ORM\Column(name: 'ESCI_ID', type: 'string', length: 3)]
    public string $id;

    #[ORM\Column(name: 'ESCI_NOMBRE', type: 'string', length: 50)]
    public string $nombre;
}
