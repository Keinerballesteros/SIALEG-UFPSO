<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla COORDINADOR (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'COORDINADOR')]
class Coordinador
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_COORDINADOR', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'COOR_ID', type: 'integer')]
    public ?int $id = null;

    #[ORM\Column(name: 'UACP_CODIGOUNI', type: 'string', length: 7, unique: true)]
    public string $codigoUni;

    #[ORM\Column(name: 'COOR_ACTIVO', type: 'boolean')]
    public bool $activo = false;
}
