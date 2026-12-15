<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla CONTRAPARTE (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'CONTRAPARTE')]
class Contraparte
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_CONTRAPARTE', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'CONT_ID', type: 'integer')]
    public ?int $id = null;

    #[ORM\Column(name: 'CONT_TIPO', type: 'string', length: 10)]
    public string $tipo;
}
