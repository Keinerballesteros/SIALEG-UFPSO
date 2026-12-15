<?php
namespace App\Service;

use App\Entity as E;
use App\Security\SialegUser;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Contraparte del caso: puede ser una PERSONA o una ENTIDAD (con sus representantes), o no existir.
 * Si ya existe una persona/entidad con el mismo documento se reutiliza (p. ej. la misma entidad demandada en varios casos).
 */
final class Contrapartes
{
    public function __construct(private EntityManagerInterface $em, private Connection $db, private Solicitantes $sol, private Eliminaciones $eliminaciones) {}

    /**
     * @param SialegUser|null $u si se indica, las contrapartes que se quitan del caso quedan en el historial de eliminaciones
     */
    public function sincronizar(E\Caso $caso, array $lista, ?SialegUser $u = null): void
    {
        if (count($lista) > 10) Entrada::error('Un caso admite máximo 10 contrapartes.');
        $antes = $this->db->fetchAllKeyValue(
            "SELECT cc.CONT_ID, NVL(e.ENTI_NOMBRE, p.PERS_NOMBRE1 || ' ' || p.PERS_APELLIDO1) FROM CONTRAPARTE_CASO cc
               LEFT JOIN PERSONA p ON p.CONT_ID = cc.CONT_ID LEFT JOIN ENTIDAD e ON e.CONT_ID = cc.CONT_ID
              WHERE cc.CASO_RADICADO = :r", ['r' => $caso->id]);
        $ids = [];
        foreach ($lista as $i => $d) {
            $n = $i + 1;
            $tipo = Entrada::opcion($d, 'tipo', ['PERSONA', 'ENTIDAD'], true, "Tipo de la contraparte $n");
            $ids[] = $tipo === 'PERSONA' ? $this->persona($d, $n) : $this->entidad($d, $n);
        }
        $this->em->flush();
        $this->db->executeStatement('DELETE FROM CONTRAPARTE_CASO WHERE CASO_RADICADO = :r', ['r' => $caso->id]);
        foreach (array_unique($ids) as $id) {
            $this->db->insert('CONTRAPARTE_CASO', ['CONT_ID' => $id, 'CASO_RADICADO' => $caso->id]);
        }
        if ($u) {
            foreach (array_diff(array_keys($antes), $ids) as $quitada) {
                $this->eliminaciones->registrar($u, 'CONTRAPARTE', $quitada, "Quitó la contraparte «{$antes[$quitada]}» del caso.", $caso->id);
            }
        }
    }

    private function persona(array $d, int $n): int
    {
        $nrodi = Entrada::documento($d, 'nrodi', false, "Documento de la contraparte $n");
        $p = $nrodi ? $this->em->getRepository(E\Persona::class)->findOneBy(['nrodi' => $nrodi]) : null;
        if (!$p) {
            $c = new E\Contraparte();
            $c->tipo = 'PERSONA';
            $this->em->persist($c);
            $p = new E\Persona();
            $p->contraparte = $c;
            $this->em->persist($p);
        }
        $p->nrodi = $nrodi;
        $p->tipoDocumento = $this->sol->ref(E\TipoDocumento::class, $d['tipoDocumento'] ?? null, false, 'Tipo de documento');
        $p->nombre1 = Entrada::texto($d, 'nombre1', 50, true, "Nombre de la contraparte $n");
        $p->nombre2 = Entrada::texto($d, 'nombre2', 50);
        $p->apellido1 = Entrada::texto($d, 'apellido1', 50, true, "Apellido de la contraparte $n");
        $p->apellido2 = Entrada::texto($d, 'apellido2', 50);
        $p->celular = Entrada::telefono($d, 'celular', false, "Teléfono de la contraparte $n");
        $p->email = Entrada::email($d, 'email', false, "Correo de la contraparte $n");
        $p->direccion = Entrada::texto($d, 'direccion', 200);
        $this->em->flush();
        return $p->contraparte->id;
    }

    private function entidad(array $d, int $n): int
    {
        $nrodi = Entrada::documento($d, 'nrodi', false, "NIT de la entidad $n");
        $e = $nrodi ? $this->em->getRepository(E\Entidad::class)->findOneBy(['nrodi' => $nrodi]) : null;
        if (!$e) {
            $c = new E\Contraparte();
            $c->tipo = 'ENTIDAD';
            $this->em->persist($c);
            $e = new E\Entidad();
            $e->contraparte = $c;
            $this->em->persist($e);
        }
        $e->nrodi = $nrodi;
        $e->tipoDocumento = $this->sol->ref(E\TipoDocumento::class, $d['tipoDocumento'] ?? ($nrodi ? 'NIT' : null), false, 'Tipo de documento');
        $e->nombre = Entrada::texto($d, 'nombre', 500, true, "Nombre de la entidad $n");
        $e->celular = Entrada::telefono($d, 'celular', false, "Teléfono de la entidad $n");
        $e->email = Entrada::email($d, 'email', false, "Correo de la entidad $n");
        $e->direccion = Entrada::texto($d, 'direccion', 200);
        $this->em->flush();

        if (isset($d['representantes']) && is_array($d['representantes'])) {
            $this->db->executeStatement('DELETE FROM REPRESENTANTE WHERE ENTI_ID = :e', ['e' => $e->id]);
            foreach ($d['representantes'] as $rd) {
                if (!trim((string) ($rd['nombre1'] ?? '')) && !trim((string) ($rd['apellido1'] ?? ''))) continue;
                $r = new E\Representante();
                $r->entidad = $e;
                $r->tipo = $this->sol->ref(E\TipoRepresentante::class, $rd['tipo'] ?? 'LEG', true, 'Tipo de representante');
                $r->nombre1 = Entrada::texto($rd, 'nombre1', 50, true, 'Nombre del representante');
                $r->nombre2 = Entrada::texto($rd, 'nombre2', 50);
                $r->apellido1 = Entrada::texto($rd, 'apellido1', 50, true, 'Apellido del representante');
                $r->apellido2 = Entrada::texto($rd, 'apellido2', 50);
                $r->celular = Entrada::telefono($rd, 'celular', false, 'Teléfono del representante');
                $r->email = Entrada::email($rd, 'email', false, 'Correo del representante');
                $this->em->persist($r);
            }
        }
        return $e->contraparte->id;
    }

    /** Contrapartes del caso con la forma del formulario */
    public function paraFormulario(string $rad): array
    {
        $filas = $this->db->fetchAllAssociative(
            'SELECT k.CONT_ID AS "id", k.CONT_TIPO AS "tipo", NVL(p.TIDO_ID, e.TIDO_ID) AS "tipoDocumento", NVL(p.PERS_NRODI, e.ENTI_NRODI) AS "nrodi",
                    p.PERS_NOMBRE1 AS "nombre1", p.PERS_NOMBRE2 AS "nombre2", p.PERS_APELLIDO1 AS "apellido1", p.PERS_APELLIDO2 AS "apellido2",
                    e.ENTI_NOMBRE AS "nombre", NVL(p.PERS_CELULAR, e.ENTI_CELULAR) AS "celular", NVL(p.PERS_EMAIL, e.ENTI_EMAIL) AS "email",
                    NVL(p.PERS_DIRECCION, e.ENTI_DIRECCION) AS "direccion", e.ENTI_ID AS "entidadId"
               FROM CONTRAPARTE_CASO cc JOIN CONTRAPARTE k ON k.CONT_ID = cc.CONT_ID
               LEFT JOIN PERSONA p ON p.CONT_ID = k.CONT_ID LEFT JOIN ENTIDAD e ON e.CONT_ID = k.CONT_ID
              WHERE cc.CASO_RADICADO = :r ORDER BY k.CONT_ID', ['r' => $rad]);
        foreach ($filas as &$f) {
            $f['representantes'] = $f['entidadId'] ? $this->db->fetchAllAssociative(
                'SELECT TREP_ID AS "tipo", REPR_NOMBRE1 AS "nombre1", REPR_NOMBRE2 AS "nombre2", REPR_APELLIDO1 AS "apellido1",
                        REPR_APELLIDO2 AS "apellido2", REPR_CELULAR AS "celular", REPR_EMAIL AS "email"
                   FROM REPRESENTANTE WHERE ENTI_ID = :e ORDER BY REPR_ID', ['e' => $f['entidadId']]) : [];
            unset($f['entidadId']);
        }
        return $filas;
    }
}
