<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Archivos de las observaciones y actas de convenio
#[ORM\Entity]
#[ORM\Table(name: 'ARCHIVO_CONVENIO')]
class ArchivoConvenio
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_ARCHIVO_CONVENIO', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'ARCO_ID', type: 'integer')]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: RegistroConvenio::class)]
    #[ORM\JoinColumn(name: 'RECO_ID', referencedColumnName: 'RECO_ID', nullable: false)]
    public RegistroConvenio $registro;

    #[ORM\Column(name: 'ARCO_NOMBRE', type: 'string', length: 255)]
    public string $nombre;

    #[ORM\Column(name: 'ARCO_MIME', type: 'string', length: 100)]
    public string $mime;

    #[ORM\Column(name: 'ARCO_TAMANO', type: 'integer')]
    public int $tamano;

    #[ORM\Column(name: 'ARCO_ARCHIVO', type: 'blob')]
    public mixed $archivo = null;
}
