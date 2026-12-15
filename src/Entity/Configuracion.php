<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Ajustes generales del consultorio (por ejemplo HORARIO_ABIERTO = 1 mientras los estudiantes pueden escoger turno)
#[ORM\Entity]
#[ORM\Table(name: 'CONFIGURACION')]
class Configuracion
{
    #[ORM\Id]
    #[ORM\Column(name: 'CONF_CLAVE', type: 'string', length: 40)]
    public string $clave;

    #[ORM\Column(name: 'CONF_VALOR', type: 'string', length: 200)]
    public string $valor;
}
