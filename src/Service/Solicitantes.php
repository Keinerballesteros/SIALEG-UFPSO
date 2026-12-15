<?php
namespace App\Service;

use App\Entity as E;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Registro y actualización del solicitante (usuario del consultorio).
 * Se usa desde Consultas y desde la Entrevista: si el documento ya existe se actualizan sus datos.
 */
final class Solicitantes
{
    /** propiedad => clase del catálogo */
    private const CATALOGOS = [
        'tipoDocumento' => E\TipoDocumento::class, 'nacionalidad' => E\Pais::class, 'municipio' => E\Municipio::class,
        'estadoCivil' => E\EstadoCivil::class, 'sexo' => E\Sexo::class, 'identidadGenero' => E\IdentidadGenero::class,
        'orientacionSexual' => E\OrientacionSexual::class, 'grupoEtnico' => E\GrupoEtnico::class,
        'condicionSocial' => E\CondicionSocial::class, 'ocupacion' => E\Ocupacion::class, 'nivelAcademico' => E\NivelAcademico::class,
    ];

    public function __construct(private EntityManagerInterface $em, private Connection $db) {}

    public function ref(string $clase, mixed $id, bool $obligatorio = false, string $etiqueta = ''): ?object
    {
        if ($id === null || $id === '') {
            if ($obligatorio) Entrada::error("Selecciona «{$etiqueta}».");
            return null;
        }
        return $this->em->find($clase, $id) ?? Entrada::error("El valor seleccionado en «{$etiqueta}» no existe.");
    }

    /** @param bool $completo en la entrevista se exige el perfil socioeconómico completo */
    public function guardar(array $d, bool $completo = false): E\Solicitante
    {
        $nrodi = Entrada::documento($d, 'nrodi', true, 'Número de documento');
        $s = $this->em->getRepository(E\Solicitante::class)->findOneBy(['nrodi' => $nrodi]);
        if (!$s) {
            $s = new E\Solicitante();
            $s->nrodi = $nrodi;
            $s->fechaRegistro = new \DateTimeImmutable();
        }

        foreach (self::CATALOGOS as $prop => $clase) {
            $s->$prop = $this->ref($clase, $d[$prop] ?? null, $prop === 'tipoDocumento', $prop === 'tipoDocumento' ? 'Tipo de documento' : $prop);
        }
        $s->nombre1 = Entrada::texto($d, 'nombre1', 50, true, 'Primer nombre');
        $s->nombre2 = Entrada::texto($d, 'nombre2', 50);
        $s->apellido1 = Entrada::texto($d, 'apellido1', 50, true, 'Primer apellido');
        $s->apellido2 = Entrada::texto($d, 'apellido2', 50);
        $s->fechaNacimiento = Entrada::fecha($d, 'fechaNacimiento', true, 'Fecha de nacimiento');
        if ($s->fechaNacimiento > new \DateTimeImmutable()) Entrada::error('La fecha de nacimiento no puede ser futura.');
        $s->lugarNacimiento = Entrada::texto($d, 'lugarNacimiento', 100);
        $s->celular = Entrada::telefono($d, 'celular', true, 'Teléfono');
        $s->email = Entrada::email($d, 'email', false, 'Correo electrónico');
        $s->direccion = Entrada::texto($d, 'direccion', 200, $completo, 'Dirección');
        $s->otroContactoDireccion = Entrada::texto($d, 'otroContactoDireccion', 200);
        $s->otroContactoTelefono = Entrada::telefono($d, 'otroContactoTelefono', false, 'Teléfono de otro contacto');
        // Opciones «Otro»: se exige escribir cuál
        $s->ocupacionOtra = Entrada::texto($d, 'ocupacionOtra', 100, $s->ocupacion?->id === 'OTR', '¿Cuál ocupación?');
        $s->estudiosCual = Entrada::texto($d, 'estudiosCual', 100, $s->nivelAcademico?->id === 'OTR', '¿Cuáles estudios?');
        $s->paisOtro = $s->nacionalidad?->id === 'OTR' ? Entrada::texto($d, 'paisOtro', 50, true, '¿Cuál país?') : null;
        $s->orientacionOtra = $s->orientacionSexual?->id === 'OTR' ? Entrada::texto($d, 'orientacionOtra', 50, true, '¿Cuál orientación sexual?') : null;
        $s->grupoSisben = Entrada::texto($d, 'grupoSisben', 5);
        $s->ingresos = Entrada::numero($d, 'ingresos', 'Ingresos');
        $s->nroTotalHijos = Entrada::texto($d, 'nroTotalHijos', 2);
        $s->nroHijosMenores = Entrada::texto($d, 'nroHijosMenores', 2);
        $s->cabezaHogar = Entrada::siNo($d, 'cabezaHogar');
        $s->victimaConflicto = Entrada::siNo($d, 'victimaConflicto', $completo, '¿Víctima de violencia por conflicto armado?');
        $s->registradoRuv = Entrada::siNo($d, 'registradoRuv');
        $s->hechoVictimizante = Entrada::texto($d, 'hechoVictimizante', 200);
        $s->victimaVbg = Entrada::siNo($d, 'victimaVbg', $completo, '¿Víctima de violencia de género?');
        $s->tipoViolencia = Entrada::texto($d, 'tipoViolencia', 100);
        $s->discapacidadMultiple = Entrada::texto($d, 'discapacidadMultiple', 100);
        if ($completo) {
            foreach (['municipio' => 'Municipio de residencia', 'sexo' => 'Sexo', 'condicionSocial' => 'Estrato', 'ocupacion' => 'Ocupación', 'nivelAcademico' => 'Estudios'] as $k => $et) {
                if (!$s->$k) Entrada::error("Selecciona «{$et}».");
            }
        }
        $this->em->persist($s);
        $this->em->flush();

        // Relaciones múltiples: discapacidades y poblaciones
        $this->db->executeStatement('DELETE FROM SOLICITANTE_DISCAPACIDAD WHERE SOLI_ID = :s', ['s' => $s->id]);
        foreach (array_unique((array) ($d['discapacidades'] ?? [])) as $disc) {
            if ($this->em->find(E\Discapacidad::class, $disc)) {
                $this->db->insert('SOLICITANTE_DISCAPACIDAD', ['SOLI_ID' => $s->id, 'DISC_ID' => $disc]);
            }
        }
        $this->db->executeStatement('DELETE FROM SOLICITANTE_POBLACION WHERE SOLI_ID = :s', ['s' => $s->id]);
        foreach (array_unique((array) ($d['poblaciones'] ?? [])) as $pob) {
            if ($this->em->find(E\Poblacion::class, $pob)) {
                $this->db->insert('SOLICITANTE_POBLACION', ['SOLI_ID' => $s->id, 'POBL_ID' => $pob]);
            }
        }
        return $s;
    }

    /** Datos del solicitante con las mismas claves que usa el formulario */
    public function leer(int $id): array
    {
        $r = $this->db->fetchAssociative(
            'SELECT SOLI_ID AS "id", TIDO_ID AS "tipoDocumento", SOLI_NRODI AS "nrodi", SOLI_NOMBRE1 AS "nombre1", SOLI_NOMBRE2 AS "nombre2",
                    SOLI_APELLIDO1 AS "apellido1", SOLI_APELLIDO2 AS "apellido2", TO_CHAR(SOLI_FECHANACIMIENTO, \'YYYY-MM-DD\') AS "fechaNacimiento",
                    SOLI_LUGARNACIMIENTO AS "lugarNacimiento", PAIS_ID AS "nacionalidad", MUNI_ID AS "municipio", SOLI_CELULAR AS "celular",
                    SOLI_EMAIL AS "email", SOLI_DIRECCION AS "direccion", SOLI_OTROCONTACTODIR AS "otroContactoDireccion",
                    SOLI_OTROCONTACTOTEL AS "otroContactoTelefono", ESCI_ID AS "estadoCivil", SEXO_ID AS "sexo", IDGE_ID AS "identidadGenero",
                    ORSE_ID AS "orientacionSexual", GRET_ID AS "grupoEtnico", COSO_ID AS "condicionSocial", SOLI_GRUPOSISBEN AS "grupoSisben",
                    SOLI_INGRESOS AS "ingresos", OCUP_ID AS "ocupacion", SOLI_OCUPACIONOTRA AS "ocupacionOtra", NIAC_ID AS "nivelAcademico",
                    SOLI_ESTUDIOSCUAL AS "estudiosCual", SOLI_NROTOTALHIJOS AS "nroTotalHijos", SOLI_NROHIJMENEDAD AS "nroHijosMenores",
                    SOLI_CABEZAHOGAR AS "cabezaHogar", SOLI_VICTIMACONFLICTO AS "victimaConflicto", SOLI_REGISTRADORUV AS "registradoRuv",
                    SOLI_HECHOVICTIMIZANTE AS "hechoVictimizante", SOLI_VICTIMAVBG AS "victimaVbg", SOLI_TIPOVIOLENCIA AS "tipoViolencia",
                    SOLI_DISCMULTIPLE AS "discapacidadMultiple", SOLI_FECHAREGI AS "fechaRegistro",
                    SOLI_PAISOTRO AS "paisOtro", SOLI_ORIENTACIONOTRA AS "orientacionOtra"
               FROM SOLICITANTE WHERE SOLI_ID = :i', ['i' => $id]
        ) ?: throw new NotFoundHttpException('Solicitante no encontrado.');
        $r['discapacidades'] = $this->db->fetchFirstColumn('SELECT DISC_ID FROM SOLICITANTE_DISCAPACIDAD WHERE SOLI_ID = :i', ['i' => $id]);
        $r['poblaciones'] = $this->db->fetchFirstColumn('SELECT POBL_ID FROM SOLICITANTE_POBLACION WHERE SOLI_ID = :i', ['i' => $id]);
        return $r;
    }

    public function idPorDocumento(string $nrodi): ?int
    {
        $v = $this->db->fetchOne('SELECT SOLI_ID FROM SOLICITANTE WHERE SOLI_NRODI = :n', ['n' => strtoupper(trim($nrodi))]);
        return $v === false ? null : (int) $v;
    }
}
