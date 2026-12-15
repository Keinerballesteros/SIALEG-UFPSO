<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla USUARIO_SIN_PRERREGISTRO (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'USUARIO_SIN_PRERREGISTRO')]
class UsuarioSinPrerregistro
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_USUARIO_SIN_PRERREGISTRO', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'USSP_ID', type: 'integer')]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Acceso::class)]
    #[ORM\JoinColumn(name: 'ACCE_ID', referencedColumnName: 'ACCE_ID', nullable: false)]
    public Acceso $acceso;
}
