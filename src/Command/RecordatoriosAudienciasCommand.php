<?php
namespace App\Command;

use App\Service\Alertas;
use App\Service\Audiencias;
use App\Service\Practicas;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Inactiva a los estudiantes cuya fecha de salida ya pasó y envía los recordatorios de audiencias (3 días y 1 día antes) y de los plazos que fija el asesor. Lo ejecuta el servicio "scheduler" de docker-compose
 * cada 15 minutos; en un servidor se puede programar con cron:  *&#47;15 * * * * php bin/console app:recordatorios-audiencias
 */
#[AsCommand(name: 'app:recordatorios-audiencias', description: 'Envía por correo y en la app los recordatorios de audiencias próximas')]
final class RecordatoriosAudienciasCommand extends Command
{
    public function __construct(private Audiencias $audiencias, private Alertas $alertas, private Practicas $practicas)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $inactivos = $this->practicas->inactivarVencidos();
        $n = $this->audiencias->enviarRecordatorios() + $this->alertas->enviarRecordatorios();
        $output->writeln(sprintf('[%s] Recordatorios enviados: %d · Estudiantes inactivados por fecha de salida: %d', date('Y-m-d H:i'), $n, $inactivos));
        return Command::SUCCESS;
    }
}
