<?php
namespace App\Controller\Api;

use App\Security\SialegUser;
use App\Service\NivelPermiso;
use App\Service\PermisoService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * Utilidades comunes de los controladores de la API.
 * La validación de campos está en App\Service\Entrada.
 */
abstract class ApiBase extends AbstractController
{
    protected PermisoService $permisos;

    #[Required]
    public function setPermisos(PermisoService $permisos): void
    {
        $this->permisos = $permisos;
    }

    protected function usuario(): SialegUser
    {
        $u = $this->getUser();
        if (!$u instanceof SialegUser) {
            throw $this->createAccessDeniedException();
        }
        return $u;
    }

    /** Exige permiso sobre el módulo (bits: VER 4, EDITAR 2, ELIMINAR 1, AGREGAR 8) */
    protected function exigir(string $modulo, int $bit = NivelPermiso::VER): SialegUser
    {
        $u = $this->usuario();
        $this->permisos->exigir($u, $modulo, $bit);
        return $u;
    }

    protected function puede(string $modulo, int $bit = NivelPermiso::VER): bool
    {
        return $this->permisos->tiene($this->usuario(), $modulo, $bit);
    }

    /** Cuerpo JSON o, en un formulario multipart, el JSON enviado en el campo "datos" */
    protected function datos(Request $r): array
    {
        if ($r->request->has('datos')) {
            return json_decode((string) $r->request->get('datos'), true) ?? [];
        }
        if (str_contains((string) $r->headers->get('Content-Type'), 'multipart/form-data')) {
            return $r->request->all();
        }
        return json_decode($r->getContent() ?: '[]', true) ?? [];
    }
}
