<?php
namespace App\Command;

use App\Service\Notificador;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Envía un correo de prueba con la plantilla de notificaciones para comprobar la configuración (MAILER_DSN).
 *   php bin/console app:probar-correo usuario@ufpso.edu.co
 */
#[AsCommand(name: 'app:probar-correo', description: 'Envía un correo de prueba con la plantilla de SIALEG')]
final class ProbarCorreoCommand extends Command
{
    public function __construct(private Notificador $notificador)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('correo', InputArgument::REQUIRED, 'Dirección que recibe la prueba');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $correo = (string) $input->getArgument('correo');
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $io->error('La dirección de correo no es válida.');
            return Command::FAILURE;
        }
        $dsn = (string) ($_SERVER['MAILER_DSN'] ?? $_ENV['MAILER_DSN'] ?? '');
        $io->writeln('Transporte: ' . (explode(':', $dsn)[0] ?: 'sin configurar'));

        $ok = $this->notificador->enviar($correo, 'Prueba de SIALEG', 'Correo de prueba',
            "Si estás leyendo este mensaje, las notificaciones por correo de SIALEG funcionan correctamente.\nFecha del envío: " . date('d/m/Y h:i a'),
            '/perfil');
        if (!$ok) {
            $io->error('No se pudo enviar. Revisa MAILER_DSN (y en Gmail, que sea una contraseña de aplicación).');
            return Command::FAILURE;
        }
        $io->success(str_starts_with($dsn, 'smtp://mailer')
            ? "Enviado a Mailpit: ábrelo en http://localhost:8025 (para que llegue a $correo configura SIALEG_MAILER_DSN con Gmail)."
            : "Correo enviado a $correo.");
        return Command::SUCCESS;
    }
}
