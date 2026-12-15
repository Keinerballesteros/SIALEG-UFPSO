<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Turno semanal que escogió el estudiante (uno solo). Los turnos y su cupo los define la directora: App\Service\Horarios
#[ORM\Entity]
#[ORM\Table(name: 'HORARIO_PRACTICANTE')]
#[ORM\Index(name: 'IDX_HOPR_TURNO', columns: ['TUHO_ID'])]
class HorarioPracticante
{
    #[ORM\Id]
    #[ORM\OneToOne(targetEntity: Practicante::class)]
    #[ORM\JoinColumn(name: 'PRAC_ID', referencedColumnName: 'PRAC_ID', nullable: false)]
    public Practicante $practicante;

    #[ORM\ManyToOne(targetEntity: TurnoHorario::class)]
    #[ORM\JoinColumn(name: 'TUHO_ID', referencedColumnName: 'TUHO_ID', nullable: false)]
    public TurnoHorario $turno;
}
