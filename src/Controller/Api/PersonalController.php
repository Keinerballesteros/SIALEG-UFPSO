<?php
namespace App\Controller\Api;

use App\Entity as E;
use App\Service\Codigos;
use App\Service\Entrada;
use App\Service\Horarios;
use App\Service\NivelPermiso;
use App\Service\Practicas;
use App\Service\Solicitantes;
use App\Service\Sql;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Personal del consultorio: practicantes, asesores, secretaría, dirección y administrativos.
 */
#[Route('/api')]
class PersonalController extends ApiBase
{
    /** acceso => [tipo de usuario, tabla de rol, prefijo] */
    private const ROLES = [
        'PRA' => ['ESTUDIANTE', 'PRACTICANTE', 'PRAC', E\Practicante::class],
        'ASE' => ['ADMINISTRATIVO', 'ASESOR', 'ASES', E\Asesor::class],
        'SEC' => ['ADMINISTRATIVO', 'SECRETARIA', 'SECR', E\Secretaria::class],
        'COO' => ['ADMINISTRATIVO', 'COORDINADOR', 'COOR', E\Coordinador::class],
        // Coordinador(a): asigna y transfiere casos (también queda en la tabla COORDINADOR); no aprueba ni firma
        'CRD' => ['ADMINISTRATIVO', 'COORDINADOR', 'COOR', E\Coordinador::class],
        'ADM' => ['ADMINISTRATIVO', 'ADMINISTRADOR', 'ADMI', E\Administrador::class],
        // Coordinador(a) de convenio: solo puede haber uno activo
        'COV' => ['ADMINISTRATIVO', 'COORDINADOR_CONVENIO', 'COCO', E\CoordinadorConvenio::class],
    ];

    public function __construct(private Connection $db, private EntityManagerInterface $em, private Codigos $codigos, private Solicitantes $sol, private Horarios $horarios) {}

    #[Route('/personal', methods: ['GET'])]
    public function listar(): JsonResponse
    {
        $this->exigir('PERSONAL');
        $est = $this->db->fetchAllAssociative(
            'SELECT e.UECP_CODIGOUNI AS "codigo", ' . Sql::nombre('e', 'UECP') . ' AS "nombre", e.TIDO_ID AS "tipoDocumento", e.UECP_NRODI AS "documento",
                    e.UECP_EMAIL AS "email", e.UECP_CELULAR AS "celular", e.UECP_SEMESTRECURS AS "semestre", e.ACCE_ID AS "acceso",
                    ac.ACCE_NOMBRE AS "cargo", p.PRAC_ID AS "rolId", NVL(p.PRAC_ACTIVO, 0) AS "activo", p.PRAC_FECHAINICIO AS "fechaInicio", p.PRAC_FECHAFIN AS "fechaFin",
                    NVL(p.PRAC_EXTERNO, 0) AS "externo", p.PRAC_LUGAREXTERNO AS "lugarExterno",
                    e.UECP_NOMBRE1 AS "nombre1", e.UECP_NOMBRE2 AS "nombre2", e.UECP_APELLIDO1 AS "apellido1", e.UECP_APELLIDO2 AS "apellido2",
                    (SELECT COUNT(*) FROM ASIGNACION_CASO x JOIN CASO c ON c.CASO_RADICADO = x.CASO_RADICADO
                      WHERE x.PRAC_ID = p.PRAC_ID AND x.ASCA_ACTIVA = 1 AND c.CASO_ESTADO <> \'CERRADO\') AS "casosActivos"
               FROM TV_USUARIO_ESTUDIANTE_CON_PRERREGISTRO e JOIN TVM_ACCESO ac ON ac.ACCE_ID = e.ACCE_ID
               LEFT JOIN PRACTICANTE p ON p.UECP_CODIGOUNI = e.UECP_CODIGOUNI ORDER BY 2');
        $adm = $this->db->fetchAllAssociative(
            'SELECT u.UACP_CODIGOUNI AS "codigo", ' . Sql::nombre('u', 'UACP') . ' AS "nombre", u.TIDO_ID AS "tipoDocumento", u.UACP_NRODI AS "documento",
                    u.UACP_EMAIL AS "email", u.UACP_CELULAR AS "celular", u.ACCE_ID AS "acceso", ac.ACCE_NOMBRE AS "cargo",
                    u.UACP_NOMBRE1 AS "nombre1", u.UACP_NOMBRE2 AS "nombre2", u.UACP_APELLIDO1 AS "apellido1", u.UACP_APELLIDO2 AS "apellido2",
                    COALESCE(a.ASES_ACTIVO, s.SECR_ACTIVO, c.COOR_ACTIVO, d.ADMI_ACTIVO, v.COCO_ACTIVO, 0) AS "activo", a.ASES_ID AS "rolId",
                    (SELECT LISTAGG(x.ARDE_ID, \',\') WITHIN GROUP (ORDER BY x.ARDE_ID) FROM AREA_DERECHO_ASESOR x WHERE x.ASES_ID = a.ASES_ID) AS "areas",
                    (SELECT COUNT(*) FROM ASIGNACION_CASO x JOIN CASO k ON k.CASO_RADICADO = x.CASO_RADICADO
                      WHERE x.ASES_ID = a.ASES_ID AND x.ASCA_ACTIVA = 1 AND k.CASO_ESTADO <> \'CERRADO\') AS "casosActivos"
               FROM TV_USUARIO_ADMINISTRATIVO_CON_PRERREGISTRO u JOIN TVM_ACCESO ac ON ac.ACCE_ID = u.ACCE_ID
               LEFT JOIN ASESOR a ON a.UACP_CODIGOUNI = u.UACP_CODIGOUNI LEFT JOIN SECRETARIA s ON s.UACP_CODIGOUNI = u.UACP_CODIGOUNI
               LEFT JOIN COORDINADOR c ON c.UACP_CODIGOUNI = u.UACP_CODIGOUNI LEFT JOIN ADMINISTRADOR d ON d.UACP_CODIGOUNI = u.UACP_CODIGOUNI
               LEFT JOIN COORDINADOR_CONVENIO v ON v.UACP_CODIGOUNI = u.UACP_CODIGOUNI
              ORDER BY 2');
        $horarios = $this->horarios->mapa();
        $norm = fn ($f) => ['activo' => (bool) $f['activo'], 'areas' => isset($f['areas']) && $f['areas'] ? explode(',', $f['areas']) : [],
            'externo' => (bool) ($f['externo'] ?? false), 'horario' => $f['acceso'] === 'PRA' ? ($horarios[(int) $f['rolId']] ?? []) : []] + $f;
        return $this->json(array_merge(array_map($norm, $est), array_map($norm, $adm)));
    }

    #[Route('/personal', methods: ['POST'])]
    public function crear(Request $r): JsonResponse
    {
        $this->exigir('PERSONAL', NivelPermiso::AGREGAR);
        $d = $this->datos($r);
        $acceso = Entrada::opcion($d, 'acceso', array_keys(self::ROLES), true, 'Cargo');
        [$tipo, , , $claseRol] = self::ROLES[$acceso];
        if ($acceso === 'COV') $this->exigirUnicoConvenio();
        $nrodi = Entrada::documento($d, 'documento', true, 'Número de documento');
        $existe = $this->db->fetchOne('SELECT 1 FROM TV_USUARIO_ESTUDIANTE_CON_PRERREGISTRO WHERE UECP_NRODI = :n UNION SELECT 1 FROM TV_USUARIO_ADMINISTRATIVO_CON_PRERREGISTRO WHERE UACP_NRODI = :n', ['n' => $nrodi]);
        if ($existe) throw new ConflictHttpException('Ya existe un usuario con ese número de documento.');

        // El código del estudiante lo asigna la universidad al inicio del semestre (identificador único): se digita.
        // Los administrativos reciben un código de 7 dígitos generado por el sistema.
        $codigoEstudiante = null;
        if ($tipo === 'ESTUDIANTE') {
            $codigoEstudiante = preg_replace('/\D/', '', (string) Entrada::texto($d, 'codigo', 7, true, 'Código de estudiante'));
            if (!preg_match('/^\d{7}$/', $codigoEstudiante)) Entrada::error('El código de estudiante debe tener 7 dígitos (por ejemplo 0345679).');
            $repetido = $this->db->fetchOne('SELECT 1 FROM TV_USUARIO_ESTUDIANTE_CON_PRERREGISTRO WHERE UECP_CODIGOUNI = :c
                                               UNION SELECT 1 FROM TV_USUARIO_ADMINISTRATIVO_CON_PRERREGISTRO WHERE UACP_CODIGOUNI = :c', ['c' => $codigoEstudiante]);
            if ($repetido) throw new ConflictHttpException("El código $codigoEstudiante ya está registrado.");
        }

        // Hasta cuándo estará el estudiante: se valida antes de abrir la transacción
        if ($acceso === 'PRA') Practicas::validarSalida(Entrada::fecha($d, 'fechaFin', true, 'Fecha de salida'));

        $codigo = $this->em->wrapInTransaction(function () use ($d, $acceso, $tipo, $claseRol, $nrodi, $codigoEstudiante) {
            $u = $tipo === 'ESTUDIANTE' ? new E\UsuarioEstudiante() : new E\UsuarioAdministrativo();
            $u->codigoUni = $codigoEstudiante ?? $this->codigos->administrativo();
            $u->nrodi = $nrodi;
            $u->acceso = $this->em->find(E\Acceso::class, $acceso);
            $this->llenar($u, $d, $tipo);
            if ($tipo === 'ESTUDIANTE') {
                $u->rol = $this->em->find(E\Rol::class, '01');
            }
            $this->em->persist($u);

            $rol = new $claseRol();
            $rol->codigoUni = $u->codigoUni;
            $rol->activo = true;
            if ($rol instanceof E\Practicante) {
                $rol->fechaInicio = new \DateTimeImmutable('today');
                $this->llenarPractica($rol, $d);
            }
            $this->em->persist($rol);
            $this->em->flush();
            if ($rol instanceof E\Asesor) $this->guardarArea($rol->id, $d);
            return $u->codigoUni;
        });
        return $this->json(['codigo' => $codigo, 'mensaje' => "Usuario registrado con el código $codigo."], 201);
    }

    #[Route('/personal/{codigo<\d{7}>}', methods: ['PUT'])]
    public function editar(string $codigo, Request $r): JsonResponse
    {
        $this->exigir('PERSONAL', NivelPermiso::EDITAR);
        $d = $this->datos($r);
        $u = $this->em->find(E\UsuarioEstudiante::class, $codigo) ?? $this->em->find(E\UsuarioAdministrativo::class, $codigo)
            ?? throw $this->createNotFoundException('Usuario no encontrado.');
        $tipo = $u instanceof E\UsuarioEstudiante ? 'ESTUDIANTE' : 'ADMINISTRATIVO';
        $this->em->wrapInTransaction(function () use ($u, $d, $tipo, $codigo) {
            $this->llenar($u, $d, $tipo);
            $this->em->flush();
            if ($u->acceso->id === 'ASE' && isset($d['areas'])) {
                $asesId = (int) $this->db->fetchOne('SELECT ASES_ID FROM ASESOR WHERE UACP_CODIGOUNI = :c', ['c' => $codigo]);
                if ($asesId) $this->guardarArea($asesId, $d);
            }
            if ($u->acceso->id === 'PRA' && ($p = $this->em->getRepository(E\Practicante::class)->findOneBy(['codigoUni' => $codigo]))) {
                $this->llenarPractica($p, $d);
                $this->em->flush();
            }
        });
        return $this->json(['mensaje' => 'Datos actualizados.']);
    }

    #[Route('/personal/{codigo<\d{7}>}/estado', methods: ['POST'])]
    public function estado(string $codigo, Request $r): JsonResponse
    {
        $yo = $this->exigir('PERSONAL', NivelPermiso::EDITAR);
        if ($yo->codigoUni === $codigo) throw new AccessDeniedHttpException('No puedes desactivar tu propio usuario.');
        $activo = (bool) ($this->datos($r)['activo'] ?? false);
        $acceso = $this->db->fetchOne('SELECT ACCE_ID FROM TV_USUARIO_ESTUDIANTE_CON_PRERREGISTRO WHERE UECP_CODIGOUNI = :c
                                        UNION SELECT ACCE_ID FROM TV_USUARIO_ADMINISTRATIVO_CON_PRERREGISTRO WHERE UACP_CODIGOUNI = :c', ['c' => $codigo])
            ?: throw $this->createNotFoundException('Usuario no encontrado.');
        [, $tabla, $p] = self::ROLES[$acceso];
        if ($activo && $acceso === 'COV') $this->exigirUnicoConvenio($codigo);
        $salida = null;
        if ($activo && $acceso === 'PRA') {
            $salida = Entrada::fecha($this->datos($r), 'fechaFin', true, 'Fecha de salida');
            Practicas::validarSalida($salida);
            // Al volver, su horario ocupa cupos otra vez: pierde las franjas que ya se llenaron
            $pracId = (int) $this->db->fetchOne('SELECT PRAC_ID FROM PRACTICANTE WHERE UECP_CODIGOUNI = :c', ['c' => $codigo]);
            if ($pracId) $liberadas = $this->db->transactional(fn () => $this->horarios->liberarSinCupo($pracId));
        }
        $col = $acceso === 'PRA' ? 'UECP_CODIGOUNI' : 'UACP_CODIGOUNI';
        // Al activar se registra la nueva fecha de salida; al desactivar queda la fecha real en que salió
        $extra = $acceso === 'PRA' ? ($activo ? ", PRAC_FECHAFIN = TO_DATE(:f, 'YYYY-MM-DD')" : ', PRAC_FECHAFIN = TRUNC(SYSDATE)') : '';
        $params = ['a' => (int) $activo, 'c' => $codigo] + ($salida ? ['f' => $salida->format('Y-m-d')] : []);
        $n = $this->db->executeStatement("UPDATE $tabla SET {$p}_ACTIVO = :a $extra WHERE $col = :c", $params);
        if ($n === 0) {
            $this->db->executeStatement("INSERT INTO $tabla ({$p}_ID, $col, {$p}_ACTIVO" . ($acceso === 'PRA' ? ', PRAC_FECHAINICIO, PRAC_FECHAFIN' : '') . ")
                VALUES (SEQ_$tabla.NEXTVAL, :c, :a" . ($acceso === 'PRA' ? ", TRUNC(SYSDATE), " . ($salida ? "TO_DATE(:f, 'YYYY-MM-DD')" : 'TRUNC(SYSDATE)') : '') . ')', $params);
        }
        $pendientes = 0;
        if (!$activo && in_array($acceso, ['PRA', 'ASE'], true)) {
            $pendientes = (int) $this->db->fetchOne(
                "SELECT COUNT(*) FROM ASIGNACION_CASO x JOIN CASO c ON c.CASO_RADICADO = x.CASO_RADICADO JOIN $tabla r ON r.{$p}_ID = x.{$p}_ID
                  WHERE r.$col = :c AND x.ASCA_ACTIVA = 1 AND c.CASO_ESTADO <> 'CERRADO'", ['c' => $codigo]);
        }
        return $this->json([
            'mensaje' => $activo ? 'Usuario activado.' . (empty($liberadas) ? '' : " Perdió su turno porque se llenó mientras estaba inactivo: debe escoger otro en su perfil.") : 'Usuario desactivado.' . ($pendientes ? " Tiene $pendientes caso(s) en trámite: transfiérelos desde el módulo Casos." : ''),
        ]);
    }

    private function llenar(object $u, array $d, string $tipo): void
    {
        $u->tipoDocumento = $this->sol->ref(E\TipoDocumento::class, $d['tipoDocumento'] ?? 'CC', true, 'Tipo de documento');
        $u->nombre1 = Entrada::texto($d, 'nombre1', 50, true, 'Primer nombre');
        $u->nombre2 = Entrada::texto($d, 'nombre2', 50);
        $u->apellido1 = Entrada::texto($d, 'apellido1', 50, true, 'Primer apellido');
        $u->apellido2 = Entrada::texto($d, 'apellido2', 50);
        $u->celular = Entrada::telefono($d, 'celular', false, 'Celular');
        $u->email = Entrada::email($d, 'email', true, 'Correo institucional');
        if ($tipo === 'ESTUDIANTE') {
            $u->semestrecurs = Entrada::texto($d, 'semestre', 2, true, 'Semestre');
        }
    }

    /** El asesor se especializa en una única área */
    private function guardarArea(int $asesId, array $d): void
    {
        $areas = array_values(array_unique((array) ($d['areas'] ?? [])));
        if (count($areas) !== 1) Entrada::error('Selecciona el área del derecho del abogado asesor (una sola).');
        $area = $this->sol->ref(E\AreaDerecho::class, $areas[0], true, 'Área del abogado asesor');
        $this->db->executeStatement('DELETE FROM AREA_DERECHO_ASESOR WHERE ASES_ID = :a', ['a' => $asesId]);
        $this->db->insert('AREA_DERECHO_ASESOR', ['ARDE_ID' => $area->id, 'ASES_ID' => $asesId]);
    }

    private function llenarPractica(E\Practicante $p, array $d): void
    {
        $salida = Entrada::fecha($d, 'fechaFin', true, 'Fecha de salida');
        // A un estudiante inactivo se le pueden corregir los datos sin cambiar la fecha en que salió
        if ($p->activo && $salida != $p->fechaFin) Practicas::validarSalida($salida);
        $p->fechaFin = $salida;
        $p->externo = (bool) ($d['externo'] ?? false);
        $p->lugarExterno = $p->externo ? Entrada::texto($d, 'lugarExterno', 300, true, 'Lugar donde realiza la práctica') : null;
    }

    private function exigirUnicoConvenio(?string $excepto = null): void
    {
        if ($this->db->fetchOne('SELECT 1 FROM COORDINADOR_CONVENIO WHERE COCO_ACTIVO = 1 AND UACP_CODIGOUNI <> :c', ['c' => $excepto ?? '-'])) {
            throw new ConflictHttpException('Ya hay un coordinador(a) de convenio activo: desactívalo antes de registrar o activar otro.');
        }
    }

    /** Practicantes y asesores activos para asignar / transferir casos (dirección) */
    #[Route('/personal/asignables', methods: ['GET'])]
    public function asignables(): JsonResponse
    {
        $u = $this->usuario();
        if (!$u->esDireccion()) throw new AccessDeniedHttpException();
        $horarios = $this->horarios->mapa();
        return $this->json([
            'practicantes' => array_map(fn ($p) => ['porArea' => self::porArea($p['porArea']), 'externo' => (bool) $p['externo'], 'horario' => $horarios[(int) $p['id']] ?? []] + $p, $this->db->fetchAllAssociative(
                'SELECT p.PRAC_ID AS "id", ' . Sql::nombre('e', 'UECP') . ' AS "nombre", e.UECP_CODIGOUNI AS "codigo", e.UECP_SEMESTRECURS AS "semestre",
                        (SELECT COUNT(*) FROM ASIGNACION_CASO x JOIN CASO c ON c.CASO_RADICADO = x.CASO_RADICADO
                          WHERE x.PRAC_ID = p.PRAC_ID AND x.ASCA_ACTIVA = 1 AND c.CASO_ESTADO <> \'CERRADO\') AS "casosActivos",
                        p.PRAC_EXTERNO AS "externo", (SELECT LISTAGG(ARDE_NOMBRE || \':\' || N, \'|\') WITHIN GROUP (ORDER BY ARDE_NOMBRE) FROM (
                             SELECT ar.ARDE_NOMBRE, x.PRAC_ID AS QUIEN, COUNT(*) AS N FROM ASIGNACION_CASO x JOIN CASO c ON c.CASO_RADICADO = x.CASO_RADICADO
                               JOIN AREA_DERECHO ar ON ar.ARDE_ID = c.ARDE_ID WHERE x.ASCA_ACTIVA = 1 AND c.CASO_ESTADO <> \'CERRADO\' GROUP BY ar.ARDE_NOMBRE, x.PRAC_ID) z
                           WHERE z.QUIEN = p.PRAC_ID) AS "porArea"
                   FROM PRACTICANTE p JOIN TV_USUARIO_ESTUDIANTE_CON_PRERREGISTRO e ON e.UECP_CODIGOUNI = p.UECP_CODIGOUNI
                  WHERE p.PRAC_ACTIVO = 1 ORDER BY 5, 2')),
            'asesores' => array_map(fn ($a) => ['areas' => $a['areas'] ? explode(',', $a['areas']) : []] + $a, $this->db->fetchAllAssociative(
                'SELECT a.ASES_ID AS "id", ' . Sql::nombre('u', 'UACP') . ' AS "nombre",
                        (SELECT LISTAGG(x.ARDE_ID, \',\') WITHIN GROUP (ORDER BY x.ARDE_ID) FROM AREA_DERECHO_ASESOR x WHERE x.ASES_ID = a.ASES_ID) AS "areas",
                        (SELECT COUNT(*) FROM ASIGNACION_CASO x JOIN CASO c ON c.CASO_RADICADO = x.CASO_RADICADO
                          WHERE x.ASES_ID = a.ASES_ID AND x.ASCA_ACTIVA = 1 AND c.CASO_ESTADO <> \'CERRADO\') AS "casosActivos"
                   FROM ASESOR a JOIN TV_USUARIO_ADMINISTRATIVO_CON_PRERREGISTRO u ON u.UACP_CODIGOUNI = a.UACP_CODIGOUNI
                  WHERE a.ASES_ACTIVO = 1 ORDER BY 2')),
        ]);
    }

    /** «Civil:2|Penal:1» → [['area' => 'Civil', 'casos' => 2], ...] */
    private static function porArea(?string $texto): array
    {
        return array_map(function ($x) {
            [$area, $n] = explode(':', $x);
            return ['area' => $area, 'casos' => (int) $n];
        }, array_filter(explode('|', (string) $texto)));
    }

    // ---------------- Vistas del administrativo ----------------

    #[Route('/estudiantes', methods: ['GET'])]
    public function estudiantes(): JsonResponse
    {
        $u = $this->exigir('ESTUDIANTES');
        // Un asesor solo ve a los estudiantes que instruye (con casos sin cerrar a su cargo)
        [$donde, $par] = ['', []];
        if ($u->acceso === 'ASE') {
            $donde = "WHERE EXISTS (SELECT 1 FROM ASIGNACION_CASO x JOIN CASO c ON c.CASO_RADICADO = x.CASO_RADICADO
                                     WHERE x.PRAC_ID = p.PRAC_ID AND x.ASES_ID = :yo AND x.ASCA_ACTIVA = 1 AND c.CASO_ESTADO <> 'CERRADO')";
            $par = ['yo' => (int) $this->db->fetchOne('SELECT ASES_ID FROM ASESOR WHERE UACP_CODIGOUNI = :c', ['c' => $u->codigoUni])];
        }
        $horarios = $this->horarios->mapa();
        return $this->json(array_map(fn ($f) => ['activo' => (bool) $f['activo'], 'externo' => (bool) $f['externo'], 'horario' => $horarios[(int) $f['pracId']] ?? []] + $f, $this->db->fetchAllAssociative(
            'SELECT p.PRAC_ID AS "pracId", NVL(p.PRAC_EXTERNO, 0) AS "externo", p.PRAC_LUGAREXTERNO AS "lugarExterno", e.UECP_CODIGOUNI AS "codigo", ' . Sql::nombre('e', 'UECP') . ' AS "nombre", e.UECP_NRODI AS "documento", e.UECP_EMAIL AS "email",
                    e.UECP_CELULAR AS "celular", e.UECP_SEMESTRECURS AS "semestre", NVL(p.PRAC_ACTIVO, 0) AS "activo",
                    p.PRAC_FECHAINICIO AS "fechaInicio", p.PRAC_FECHAFIN AS "fechaFin",
                    (SELECT COUNT(*) FROM CONSULTA c WHERE c.PRAC_ID = p.PRAC_ID) AS "consultas",
                    (SELECT COUNT(*) FROM ACTA_REPARTO_ENTREVISTA a WHERE a.PRAC_ID = p.PRAC_ID) AS "entrevistas",
                    (SELECT COUNT(*) FROM ASIGNACION_CASO x JOIN CASO c ON c.CASO_RADICADO = x.CASO_RADICADO WHERE x.PRAC_ID = p.PRAC_ID AND x.ASCA_ACTIVA = 1 AND c.CASO_ESTADO <> \'CERRADO\') AS "casosActivos",
                    (SELECT COUNT(DISTINCT x.CASO_RADICADO) FROM ASIGNACION_CASO x JOIN CASO c ON c.CASO_RADICADO = x.CASO_RADICADO WHERE x.PRAC_ID = p.PRAC_ID AND c.CASO_ESTADO = \'CERRADO\') AS "casosCerrados",
                    (SELECT COUNT(*) FROM ACTUACION_ADICIONAL_PROCESO z WHERE z.PRAC_ID = p.PRAC_ID) AS "actuaciones"
               FROM TV_USUARIO_ESTUDIANTE_CON_PRERREGISTRO e LEFT JOIN PRACTICANTE p ON p.UECP_CODIGOUNI = e.UECP_CODIGOUNI ' . $donde . ' ORDER BY "nombre"', $par)));
    }

    #[Route('/profesores', methods: ['GET'])]
    public function profesores(): JsonResponse
    {
        $this->exigir('PROFESORES');
        return $this->json(array_map(fn ($f) => ['activo' => (bool) $f['activo']] + $f, $this->db->fetchAllAssociative(
            'SELECT u.UACP_CODIGOUNI AS "codigo", ' . Sql::nombre('u', 'UACP') . ' AS "nombre", u.UACP_NRODI AS "documento", u.UACP_EMAIL AS "email",
                    u.UACP_CELULAR AS "celular", a.ASES_ACTIVO AS "activo",
                    (SELECT LISTAGG(ar.ARDE_NOMBRE, \', \') WITHIN GROUP (ORDER BY ar.ARDE_NOMBRE) FROM AREA_DERECHO_ASESOR x JOIN AREA_DERECHO ar ON ar.ARDE_ID = x.ARDE_ID WHERE x.ASES_ID = a.ASES_ID) AS "areas",
                    (SELECT COUNT(*) FROM ASIGNACION_CASO x JOIN CASO c ON c.CASO_RADICADO = x.CASO_RADICADO WHERE x.ASES_ID = a.ASES_ID AND x.ASCA_ACTIVA = 1 AND c.CASO_ESTADO <> \'CERRADO\') AS "casosActivos",
                    (SELECT COUNT(*) FROM APROBACION_ASESOR_AAPR z WHERE z.ASES_ID = a.ASES_ID) AS "actuacionesRevisadas",
                    (SELECT COUNT(*) FROM APROBACION_ASESOR_ACTA z WHERE z.ASES_ID = a.ASES_ID) AS "entrevistasRevisadas"
               FROM ASESOR a JOIN TV_USUARIO_ADMINISTRATIVO_CON_PRERREGISTRO u ON u.UACP_CODIGOUNI = a.UACP_CODIGOUNI ORDER BY 2')));
    }
}
