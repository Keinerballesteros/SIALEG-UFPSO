<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla DESPACHO_JUDICIAL (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'DESPACHO_JUDICIAL')]
class DespachoJudicial
{
    #[ORM\Id]
    #[ORM\Column(name: 'DEJU_ID', type: 'string', length: 4)]
    public string $id;

    #[ORM\ManyToOne(targetEntity: Municipio::class)]
    #[ORM\JoinColumn(name: 'MUNI_ID', referencedColumnName: 'MUNI_ID', nullable: false)]
    public Municipio $municipio;

    #[ORM\Column(name: 'DEJU_NOMBRE', type: 'string', length: 500)]
    public string $nombre;

    #[ORM\Column(name: 'DEJU_DIRECCION', type: 'string', length: 500)]
    public string $direccion;

    #[ORM\Column(name: 'DEJU_TELEFONO', type: 'string', length: 15, nullable: true)]
    public ?string $telefono = null;

    #[ORM\Column(name: 'DEJU_CELULAR', type: 'string', length: 15, nullable: true)]
    public ?string $celular = null;

    #[ORM\Column(name: 'DEJU_EMAIL', type: 'string', length: 320)]
    public string $email;
}
