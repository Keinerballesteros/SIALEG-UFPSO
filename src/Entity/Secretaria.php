<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla SECRETARIA (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'SECRETARIA')]
class Secretaria
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_SECRETARIA', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'SECR_ID', type: 'integer')]
    public ?int $id = null;

    #[ORM\Column(name: 'UACP_CODIGOUNI', type: 'string', length: 7, unique: true)]
    public string $codigoUni;

    #[ORM\Column(name: 'SECR_ACTIVO', type: 'boolean')]
    public bool $activo = false;
}
