<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Turno que abre la directora para que los estudiantes escojan su horario (por ejemplo, lunes de 8:00 a 10:00 con cupo 8)
#[ORM\Entity]
#[ORM\Table(name: 'TURNO_HORARIO')]
class TurnoHorario
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_TURNO_HORARIO', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'TUHO_ID', type: 'integer')]
    public ?int $id = null;

    // 1 = lunes ... 5 = viernes
    #[ORM\Column(name: 'TUHO_DIA', type: 'smallint')]
    public int $dia;

    // HH:MM (24 horas)
    #[ORM\Column(name: 'TUHO_INICIO', type: 'string', length: 5)]
    public string $inicio;

    #[ORM\Column(name: 'TUHO_FIN', type: 'string', length: 5)]
    public string $fin;

    #[ORM\Column(name: 'TUHO_CUPO', type: 'smallint')]
    public int $cupo;
}
