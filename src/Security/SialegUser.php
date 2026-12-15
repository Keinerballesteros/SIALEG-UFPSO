<?php
namespace App\Security;

use Symfony\Component\Security\Core\User\UserInterface;

final class SialegUser implements UserInterface
{
    public function __construct(
        public readonly string $documento,
        public readonly string $codigoUni,
        public readonly string $nombre,
        public readonly string $acceso,   // ADM, COO, SEC, ASE, PRA...
        public readonly string $tipo,     // ESTUDIANTE | ADMINISTRATIVO
    ) {}

    /**
     * Accesos de la dirección del consultorio. El Coordinador(a) (CRD) asigna y transfiere casos, pero no firma ni aprueba
     * entrevistas, consultas ni cierres: eso es exclusivo del Director(a) (esDirector).
     */
    public const DIRECCION = ['COO', 'CRD'];

    public function esDireccion(): bool { return in_array($this->acceso, self::DIRECCION, true); }

    /** Director(a) del consultorio: el único que aprueba y firma */
    public function esDirector(): bool { return $this->acceso === 'COO'; }

    public function getUserIdentifier(): string { return $this->documento; }
    public function getRoles(): array { return ['ROLE_USER', 'ROLE_' . $this->acceso]; }
    public function eraseCredentials(): void {}
}
