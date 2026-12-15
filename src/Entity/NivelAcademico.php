<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla NIVEL_ACADEMICO (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'NIVEL_ACADEMICO')]
class NivelAcademico
{
    #[ORM\Id]
    #[ORM\Column(name: 'NIAC_ID', type: 'string', length: 3)]
    public string $id;

    #[ORM\Column(name: 'NIAC_NOMBRE', type: 'string', length: 50)]
    public string $nombre;
}
