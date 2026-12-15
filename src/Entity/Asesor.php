<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla ASESOR (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'ASESOR')]
class Asesor
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_ASESOR', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'ASES_ID', type: 'integer')]
    public ?int $id = null;

    #[ORM\Column(name: 'UACP_CODIGOUNI', type: 'string', length: 7, unique: true)]
    public string $codigoUni;

    #[ORM\Column(name: 'ASES_ACTIVO', type: 'boolean')]
    public bool $activo = false;
}
