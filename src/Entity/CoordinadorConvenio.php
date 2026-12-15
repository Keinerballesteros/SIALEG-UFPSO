<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Coordinador(a) de convenio: sigue a los estudiantes que hacen la práctica fuera del consultorio (solo hay uno activo)
#[ORM\Entity]
#[ORM\Table(name: 'COORDINADOR_CONVENIO')]
class CoordinadorConvenio
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_COORDINADOR_CONVENIO', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'COCO_ID', type: 'integer')]
    public ?int $id = null;

    #[ORM\Column(name: 'UACP_CODIGOUNI', type: 'string', length: 7, unique: true)]
    public string $codigoUni;

    #[ORM\Column(name: 'COCO_ACTIVO', type: 'boolean')]
    public bool $activo = false;
}
