<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla FIRMA_USUARIO (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'FIRMA_USUARIO')]
class FirmaUsuario
{
    #[ORM\Id]
    #[ORM\Column(name: 'FIUS_CODIGOUNI', type: 'string', length: 7)]
    public string $id;

    #[ORM\Column(name: 'FIUS_IMAGEN', type: 'blob')]
    public mixed $imagen = null;

    #[ORM\Column(name: 'FIUS_FECHA', type: 'datetime_immutable')]
    public \DateTimeImmutable $fecha;
}
