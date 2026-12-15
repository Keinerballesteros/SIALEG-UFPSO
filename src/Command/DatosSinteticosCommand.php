<?php
namespace App\Command;

use App\Entity as E;
use App\Service\Casos;
use App\Service\Codigos;
use App\Service\Radicados;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Datos inventados para probar SIALEG de punta a punta. No deben tomarse personas ni hechos de expedientes reales
 * (son confidenciales): por eso los usuarios y casos de ejemplo llevan apellidos como «Prueba» o «Ejemplo».
 *   php bin/console app:datos-sinteticos
 */
#[AsCommand(name: 'app:datos-sinteticos', description: 'Carga usuarios, solicitantes, consultas y casos de prueba (ficticios)')]
final class DatosSinteticosCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $em,
        private Connection $db,
        private Codigos $codigos,
        private Radicados $radicados,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        if ($this->db->fetchOne("SELECT COUNT(*) FROM SOLICITANTE WHERE SOLI_NRODI = '1090000101'") > 0) {
            $io->warning('Los datos sintéticos ya estaban cargados.');
            return Command::SUCCESS;
        }

        $this->em->wrapInTransaction(function () use ($io) {
            // ---------- Personal ----------
            // Los usuarios de prueba existentes toman códigos con el formato nuevo (034XXXX / 7 dígitos)
            $usuarios = [
                ['1000000001', 'COO', null], ['1000000002', 'SEC', null], ['1000000003', 'PRA', '09'],
                ['1000000004', 'ASE', null], ['1000000005', 'ADM', null],
            ];
            foreach ($usuarios as [$doc, $acceso]) {
                if ($acceso === 'PRA') {
                    $nuevo = $this->codigos->estudiante();
                    $this->db->executeStatement('UPDATE TV_USUARIO_ESTUDIANTE_CON_PRERREGISTRO SET UECP_CODIGOUNI = :n, UECP_CELULAR = :c,
                        UECP_NOMBRE1 = :n1, UECP_APELLIDO1 = :a1, UECP_APELLIDO2 = :a2, UECP_EMAIL = :e WHERE UECP_NRODI = :d AND UECP_CODIGOUNI NOT LIKE \'034%\'',
                        ['n' => $nuevo, 'c' => '3001112233', 'n1' => 'Valentina', 'a1' => 'Rojas', 'a2' => 'Téllez', 'e' => 'practicante@prueba.test', 'd' => $doc]);
                } else {
                    $this->db->executeStatement('UPDATE TV_USUARIO_ADMINISTRATIVO_CON_PRERREGISTRO SET UACP_CODIGOUNI = :n WHERE UACP_NRODI = :d AND LENGTH(UACP_CODIGOUNI) < 7',
                        ['n' => $this->codigos->administrativo(), 'd' => $doc]);
                }
            }
            $this->db->executeStatement("UPDATE TV_USUARIO_ADMINISTRATIVO_CON_PRERREGISTRO SET UACP_NOMBRE1 = 'Elisa', UACP_APELLIDO1 = 'Prueba', UACP_APELLIDO2 = NULL, UACP_CELULAR = '3009998877' WHERE UACP_NRODI = '1000000001'");
            $this->db->executeStatement("UPDATE TV_USUARIO_ADMINISTRATIVO_CON_PRERREGISTRO SET UACP_NOMBRE1 = 'Natalia', UACP_APELLIDO1 = 'Prueba', UACP_APELLIDO2 = NULL, UACP_CELULAR = '3007776655' WHERE UACP_NRODI = '1000000004'");
            $this->db->executeStatement("UPDATE TV_USUARIO_ADMINISTRATIVO_CON_PRERREGISTRO SET UACP_NOMBRE1 = 'Luz', UACP_NOMBRE2 = 'Dary', UACP_APELLIDO1 = 'Pabón', UACP_CELULAR = '3005554433' WHERE UACP_NRODI = '1000000002'");
            $this->db->executeStatement("UPDATE TV_USUARIO_ADMINISTRATIVO_CON_PRERREGISTRO SET UACP_NOMBRE1 = 'Hernán', UACP_APELLIDO1 = 'Quintero', UACP_CELULAR = '3004443322' WHERE UACP_NRODI = '1000000005'");

            $nuevoEst = function (string $doc, string $n1, string $a1, ?string $a2, string $email, string $sem) {
                $u = new E\UsuarioEstudiante();
                $u->codigoUni = $this->codigos->estudiante();
                $u->nrodi = $doc; $u->nombre1 = $n1; $u->apellido1 = $a1; $u->apellido2 = $a2; $u->email = $email;
                $u->celular = '300' . substr($doc, -7); $u->semestrecurs = $sem;
                $u->acceso = $this->em->find(E\Acceso::class, 'PRA');
                $u->tipoDocumento = $this->em->find(E\TipoDocumento::class, 'CC');
                $u->rol = $this->em->find(E\Rol::class, '01');
                $this->em->persist($u);
                $this->em->flush();
                return $u->codigoUni;
            };
            $nuevoAdm = function (string $doc, string $acceso, string $n1, string $a1, ?string $a2, string $email) {
                $u = new E\UsuarioAdministrativo();
                $u->codigoUni = $this->codigos->administrativo();
                $u->nrodi = $doc; $u->nombre1 = $n1; $u->apellido1 = $a1; $u->apellido2 = $a2; $u->email = $email;
                $u->celular = '301' . substr($doc, -7);
                $u->acceso = $this->em->find(E\Acceso::class, $acceso);
                $u->tipoDocumento = $this->em->find(E\TipoDocumento::class, 'CC');
                $this->em->persist($u);
                $this->em->flush();
                return $u->codigoUni;
            };
            $nuevoEst('1000000006', 'Samuel', 'Ortega', 'Lindarte', 'samuel.ortega@prueba.test', '10');
            $nuevoEst('1000000007', 'Paula', 'Prueba', null, 'paula@prueba.test', '09');
            $nuevoAdm('1000000008', 'ASE', 'Rodrigo', 'Prueba', null, 'rodrigo@prueba.test');
            $nuevoAdm('1000000009', 'ASE', 'Patricia', 'Navarro', 'Ibáñez', 'patricia.navarro@prueba.test');

            $cod = fn (string $doc) => $this->db->fetchOne('SELECT UECP_CODIGOUNI FROM TV_USUARIO_ESTUDIANTE_CON_PRERREGISTRO WHERE UECP_NRODI = :d
                UNION SELECT UACP_CODIGOUNI FROM TV_USUARIO_ADMINISTRATIVO_CON_PRERREGISTRO WHERE UACP_NRODI = :d', ['d' => $doc]);

            $rol = function (string $clase, string $doc, array $extra = []) use ($cod) {
                $r = new $clase();
                $r->codigoUni = $cod($doc);
                $r->activo = true;
                foreach ($extra as $k => $v) $r->$k = $v;
                $this->em->persist($r);
                $this->em->flush();
                return $r;
            };
            $inicio = ['fechaInicio' => new \DateTimeImmutable('-8 months')];
            $coor = $rol(E\Coordinador::class, '1000000001');
            $rol(E\Secretaria::class, '1000000002');
            $rol(E\Administrador::class, '1000000005');
            $pracVal = $rol(E\Practicante::class, '1000000003', $inicio);
            $pracSam = $rol(E\Practicante::class, '1000000006', $inicio);
            $pracPau = $rol(E\Practicante::class, '1000000007', $inicio);
            $aseNat = $rol(E\Asesor::class, '1000000004');
            $aseRod = $rol(E\Asesor::class, '1000000008');
            $asePat = $rol(E\Asesor::class, '1000000009');
            // Cada asesor atiende una única área (Civil y Laboral quedan por registrar en Personal)
            foreach ([[$aseNat, 'PUB'], [$aseRod, 'PEN'], [$asePat, 'FAM']] as [$a, $ar]) {
                $this->db->insert('AREA_DERECHO_ASESOR', ['ARDE_ID' => $ar, 'ASES_ID' => $a->id]);
            }
            foreach ([[$pracVal, '1-M'], [$pracVal, '3-M'], [$pracSam, '2-T'], [$pracPau, '4-N']] as [$pr, $franja]) {
                $this->db->insert('HORARIO_PRACTICANTE', ['PRAC_ID' => $pr->id, 'HOPR_DIA' => (int) $franja[0], 'HOPR_JORNADA' => $franja[2]]);
            }

            // ---------- Solicitantes ----------
            $sol = function (array $d) {
                $s = new E\Solicitante();
                foreach ($d as $k => $v) {
                    $s->$k = match ($k) {
                        'tipoDocumento' => $this->em->find(E\TipoDocumento::class, $v),
                        'nacionalidad' => $this->em->find(E\Pais::class, $v),
                        'municipio' => $this->em->find(E\Municipio::class, $v),
                        'sexo' => $this->em->find(E\Sexo::class, $v),
                        'estadoCivil' => $this->em->find(E\EstadoCivil::class, $v),
                        'identidadGenero' => $this->em->find(E\IdentidadGenero::class, $v),
                        'orientacionSexual' => $this->em->find(E\OrientacionSexual::class, $v),
                        'grupoEtnico' => $this->em->find(E\GrupoEtnico::class, $v),
                        'condicionSocial' => $this->em->find(E\CondicionSocial::class, $v),
                        'ocupacion' => $this->em->find(E\Ocupacion::class, $v),
                        'nivelAcademico' => $this->em->find(E\NivelAcademico::class, $v),
                        'fechaNacimiento' => new \DateTimeImmutable($v),
                        default => $v,
                    };
                }
                $s->fechaRegistro = new \DateTimeImmutable('-2 months');
                $this->em->persist($s);
                $this->em->flush();
                return $s;
            };
            $solA = $sol(['tipoDocumento' => 'CC', 'nrodi' => '1090000101', 'nombre1' => 'Gloria', 'apellido1' => 'Ejemplo', 'apellido2' => 'Prueba',
                'fechaNacimiento' => '1980-01-15', 'lugarNacimiento' => 'Ocaña', 'nacionalidad' => 'COL', 'municipio' => '54498', 'celular' => '3000000101',
                'email' => 'gloria.ejemplo@correo.test', 'direccion' => 'Calle de prueba 1 # 2-3', 'sexo' => 'F', 'estadoCivil' => 'SOL', 'identidadGenero' => 'CIS',
                'orientacionSexual' => 'HET', 'grupoEtnico' => 'NIN', 'condicionSocial' => 'E2', 'grupoSisben' => 'B1', 'ocupacion' => 'IND', 'nivelAcademico' => 'SEC',
                'nroTotalHijos' => '1', 'nroHijosMenores' => '0', 'cabezaHogar' => 'NO', 'victimaConflicto' => 'NO', 'registradoRuv' => 'NO', 'victimaVbg' => 'NO']);
            $solB = $sol(['tipoDocumento' => 'CC', 'nrodi' => '1090000102', 'nombre1' => 'Yuliana', 'apellido1' => 'Carrascal', 'apellido2' => 'Duarte',
                'fechaNacimiento' => '1995-08-02', 'lugarNacimiento' => 'Ocaña', 'nacionalidad' => 'COL', 'municipio' => '54498', 'celular' => '3115550102',
                'email' => 'yuliana.carrascal@correo.test', 'direccion' => 'Barrio La Primavera, carrera 12 # 8-45', 'sexo' => 'F', 'estadoCivil' => 'SEP', 'identidadGenero' => 'CIS',
                'orientacionSexual' => 'HET', 'grupoEtnico' => 'NIN', 'condicionSocial' => 'E2', 'grupoSisben' => 'B2', 'ocupacion' => 'IND', 'nivelAcademico' => 'SEC',
                'nroTotalHijos' => '2', 'nroHijosMenores' => '2', 'cabezaHogar' => 'SI', 'victimaConflicto' => 'NO', 'victimaVbg' => 'NO', 'ingresos' => '900000.00']);
            $solC = $sol(['tipoDocumento' => 'PPT', 'nrodi' => 'VE30111222', 'nombre1' => 'Andrés', 'apellido1' => 'Ejemplo', 'apellido2' => 'Muestra',
                'fechaNacimiento' => '2000-01-10', 'lugarNacimiento' => 'Caracas, Venezuela', 'nacionalidad' => 'VEN', 'municipio' => '54498', 'celular' => '3000000103',
                'email' => 'andres.ejemplo@correo.test', 'direccion' => 'Calle de prueba 4 # 5-6', 'sexo' => 'M', 'estadoCivil' => 'SOL', 'identidadGenero' => 'CIS',
                'grupoEtnico' => 'NIN', 'condicionSocial' => 'E1', 'ocupacion' => 'IND', 'nivelAcademico' => 'SEC', 'nroTotalHijos' => '0', 'nroHijosMenores' => '0',
                'victimaConflicto' => 'NO', 'victimaVbg' => 'NO', 'ingresos' => '800000.00']);
            $this->db->insert('SOLICITANTE_POBLACION', ['SOLI_ID' => $solC->id, 'POBL_ID' => 'MIG']);

            // ---------- Consulta (no se convierte en caso) ----------
            $c = new E\Consulta();
            $c->solicitante = $solC;
            $c->practicante = $pracPau;
            $c->area = $this->em->find(E\AreaDerecho::class, 'CIV');
            $c->fechaRegistro = new \DateTimeImmutable('-20 days');
            $c->descripcion = 'Consulta sobre un contrato de compraventa de vehículo suscrito en Venezuela y la posibilidad de demandar en Colombia.';
            $c->orientacion = 'Se orientó sobre la competencia de los jueces colombianos y la necesidad de apostillar el contrato. El monto supera la cuantía que atiende el consultorio.';
            $c->motivoNoAtencion = 'La cuantía supera el límite de atención del consultorio jurídico (Ley 2113 de 2021).';
            $this->em->persist($c);

            // ---------- Casos ----------
            $firma = $this->firmaDePrueba();
            $area = fn (string $id) => $this->em->find(E\AreaDerecho::class, $id);

            $nuevoCaso = function (string $hace, E\Solicitante $s, E\Practicante $p, string $ar, string $estado, array $caso, array $acta = []) use ($area, $firma) {
                $f = new \DateTimeImmutable($hace);
                $a = new E\ActaRepartoEntrevista();
                $a->id = $this->radicados->siguiente($f);
                $a->fechaRegistro = $f;
                $a->practicante = $p;
                $a->area = $area($ar);
                $a->solicitante = $s;
                $a->esVbg = 'NO';
                $a->autDatos = $a->autUniversidad = $a->autComunicacion = $a->autInfoCaso = 'SI';
                $a->firmaSolicitante = $firma;
                $a->firmaPracticante = $firma;
                $a->fechaEnvio = $f;
                foreach ($acta as $k => $v) $a->$k = $v;
                $this->em->persist($a);
                $k = new E\Caso();
                $k->id = $a->id;
                $k->acta = $a;
                $k->area = $a->area;
                $k->estado = $estado;
                $k->fechaRegistro = $f;
                foreach ($caso as $prop => $v) $k->$prop = $v;
                $this->em->persist($k);
                $this->em->flush();
                return $k;
            };
            $aprobar = function (E\Caso $k, E\Asesor $as, string $hace) use ($coor, $firma) {
                $x = new E\AprobacionAsesorActa();
                $x->asesor = $as; $x->actaRepartoEntrevista = $k->acta; $x->vobo = 'SI'; $x->fecha = new \DateTimeImmutable($hace); $x->firma = $firma;
                $x->observaciones = 'Entrevista completa y bien fundamentada.';
                $this->em->persist($x);
                $y = new E\AprobacionCoordinadorActa();
                $y->coordinador = $coor; $y->actaRepartoEntrevista = $k->acta; $y->vobo = 'SI'; $y->fecha = new \DateTimeImmutable($hace); $y->firma = $firma;
                $this->em->persist($y);
            };
            $asignar = function (E\Caso $k, E\Practicante $p, E\Asesor $as, string $hace) use ($coor) {
                $s = new E\AsignacionCaso();
                $s->caso = $k; $s->practicante = $p; $s->asesor = $as; $s->coordinador = $coor;
                $s->fecha = new \DateTimeImmutable($hace); $s->activa = true; $s->motivo = 'ASIGNACION';
                $this->em->persist($s);
            };
            $entidad = function (string $nombre, string $nit, string $dir, array $rep) {
                $c = new E\Contraparte(); $c->tipo = 'ENTIDAD'; $this->em->persist($c);
                $e = new E\Entidad(); $e->contraparte = $c; $e->nombre = $nombre; $e->nrodi = $nit; $e->direccion = $dir;
                $e->tipoDocumento = $this->em->find(E\TipoDocumento::class, 'NIT'); $e->email = 'notificaciones@entidad.example.test';
                $this->em->persist($e);
                $r = new E\Representante(); $r->entidad = $e; $r->tipo = $this->em->find(E\TipoRepresentante::class, 'LEG');
                [$r->nombre1, $r->apellido1, $r->apellido2] = $rep;
                $this->em->persist($r);
                $this->em->flush();
                return $c;
            };

            // Caso 1: en trámite (público) – derecho de petición sin respuesta y acción de tutela
            $k1 = $nuevoCaso('-45 days', $solA, $pracVal, 'PUB', Casos::EN_TRAMITE, [
                'hechos' => 'La usuaria reporta que la empresa de servicios públicos le cobró en tres facturas un consumo de agua que no corresponde al de su vivienda. Presentó un derecho de petición para que revisaran el medidor y no ha recibido respuesta.',
                'pretensiones' => 'Que la empresa responda la petición y revise el medidor.',
                'problemaJuridico' => '¿La falta de respuesta de la empresa vulnera el derecho de petición y permite acudir a la tutela?',
                'conceptoPracticante' => 'La tutela es viable porque venció el término legal sin respuesta de fondo.',
                'requisitoProcedibilidad' => 'NO', 'conciliable' => 'NO', 'procedenteAtencion' => 'SI',
            ], ['orientacion' => 'Se orientó a la usuaria sobre los recursos frente a la factura y sobre la tutela.',
                'pruebas' => "Documento de identidad\nFacturas reclamadas\nPetición con sello de recibido"]);
            $aprobar($k1, $aseNat, '-44 days');
            $asignar($k1, $pracSam, $aseNat, '-44 days');
            $cont = $entidad('Empresa de Servicios Públicos Ejemplo S.A. E.S.P.', '900000001', 'Calle de prueba 7 # 8-9', ['Marcos', 'Ejemplo', null]);
            $this->db->insert('CONTRAPARTE_CASO', ['CONT_ID' => $cont->id, 'CASO_RADICADO' => $k1->id]);
            $pr = new E\Proceso();
            $pr->radicado = '00000000000020260000100'; $pr->caso = $k1; $pr->despacho = $this->em->find(E\DespachoJudicial::class, 'J006');
            $pr->tipo = $this->em->find(E\TipoProceso::class, 'TUT'); $pr->fechaInicio = new \DateTimeImmutable('-30 days');
            $this->em->persist($pr);
            foreach ([['-40 days', 'Radicación del derecho de petición ante la empresa de servicios públicos.', 'APROBADA', 'Conservar el sello de recibido.'],
                         ['-30 days', 'Radicación de la acción de tutela ante el juzgado de reparto.', 'APROBADA', 'Tutela bien sustentada. Hacer seguimiento al auto admisorio.'],
                         ['-3 days', 'Asesoría a la usuaria sobre la respuesta de la empresa y solicitud de las facturas faltantes.', 'PENDIENTE', null]] as [$h, $desc, $est, $concepto]) {
                $a = new E\ActuacionAdicionalProceso();
                $a->caso = $k1; $a->proceso = $h === '-40 days' ? null : $pr; $a->practicante = $pracSam; $a->fecha = new \DateTimeImmutable($h);
                $a->descripcion = $desc; $a->estado = $est; $a->fechaRegistro = new \DateTimeImmutable($h);
                $this->em->persist($a);
                if ($concepto) {
                    $x = new E\AprobacionAsesorAapr();
                    $x->asesor = $aseNat; $x->actuacionAdicionalProceso = $a; $x->vobo = 'SI'; $x->observaciones = $concepto;
                    $x->fecha = new \DateTimeImmutable($h); $x->firma = $firma;
                    $this->em->persist($x);
                }
            }
            $au = new E\Audiencia();
            $au->caso = $k1; $au->proceso = $pr; $au->practicante = $pracSam; $au->tipo = $this->em->find(E\TipoAudiencia::class, 'OTR');
            $au->fecha = (new \DateTimeImmutable('+2 days'))->setTime(9, 30); $au->lugar = 'Juzgado Civil del Circuito de Ocaña - Sala 2';
            $au->descripcion = 'Diligencia de descargos de la entidad accionada dentro de la tutela.'; $au->estado = 'PROGRAMADA';
            $this->em->persist($au);

            // Caso 2: entrevista enviada, pendiente de revisión de la dirección (familia)
            $k2 = $nuevoCaso('-2 days', $solB, $pracVal, 'FAM', Casos::REVISION_DIRECTOR, [
                'hechos' => 'La usuaria convivió durante 8 años con el padre de sus dos hijos menores. Desde hace 6 meses él no aporta para la manutención de los niños.',
                'pretensiones' => 'Fijar una cuota alimentaria a favor de los dos hijos menores de edad.',
                'cuantia' => '600000.00',
                'problemaJuridico' => '¿Es procedente fijar cuota alimentaria a cargo del padre que incumple su obligación legal de alimentos?',
                'conceptoPracticante' => 'Citar a audiencia de conciliación como requisito de procedibilidad; si no hay acuerdo, presentar demanda de fijación de cuota alimentaria.',
                'requisitoProcedibilidad' => 'SI', 'conciliable' => 'SI', 'procedenteAtencion' => 'SI',
            ], ['pruebas' => "Registros civiles de nacimiento de los menores\nCopia de la cédula de la usuaria"]);
            $c2 = new E\Contraparte(); $c2->tipo = 'PERSONA'; $this->em->persist($c2);
            $p2 = new E\Persona(); $p2->contraparte = $c2; $p2->tipoDocumento = $this->em->find(E\TipoDocumento::class, 'CC'); $p2->nrodi = '1090000555';
            $p2->nombre1 = 'Ricardo'; $p2->apellido1 = 'Pérez'; $p2->apellido2 = 'Ascanio'; $p2->celular = '3125550555'; $p2->direccion = 'Barrio Santa Clara, Ocaña';
            $this->em->persist($p2);
            $this->em->flush();
            $this->db->insert('CONTRAPARTE_CASO', ['CONT_ID' => $c2->id, 'CASO_RADICADO' => $k2->id]);

            // Caso 3: en trámite (penal), ya conciliado: listo para solicitar el cierre
            $k3 = $nuevoCaso('-75 days', $solC, $pracPau, 'PEN', Casos::EN_TRAMITE, [
                'hechos' => 'El usuario afirma que un vecino rompió el vidrio de su local durante una discusión y no ha pagado el arreglo.',
                'pretensiones' => 'Que el vecino pague el arreglo del vidrio.',
                'problemaJuridico' => '¿Hay daño en bien ajeno y puede repararse mediante conciliación?',
                'conceptoPracticante' => 'Se recomienda citar al vecino a conciliación antes de continuar el trámite penal.',
                'requisitoProcedibilidad' => 'NO', 'conciliable' => 'SI', 'procedenteAtencion' => 'SI',
            ]);
            $aprobar($k3, $aseRod, '-74 days');
            $asignar($k3, $pracPau, $aseRod, '-74 days');
            $a3 = new E\ActuacionAdicionalProceso();
            $a3->caso = $k3; $a3->practicante = $pracPau; $a3->fecha = new \DateTimeImmutable('-60 days'); $a3->estado = 'APROBADA';
            $a3->descripcion = 'Se citó a conciliación al vecino señalado por el usuario.'; $a3->fechaRegistro = $a3->fecha;
            $this->em->persist($a3);
            $x3 = new E\AprobacionAsesorAapr();
            $x3->asesor = $aseRod; $x3->actuacionAdicionalProceso = $a3; $x3->vobo = 'SI'; $x3->observaciones = 'Citación correcta.';
            $x3->fecha = new \DateTimeImmutable('-59 days'); $x3->firma = $firma;
            $this->em->persist($x3);
            $co = new E\Conciliacion();
            $co->caso = $k3; $co->practicante = $pracPau; $co->fecha = new \DateTimeImmutable('-10 days 10:00');
            $co->descripcion = 'Las partes acordaron el pago del arreglo en dos cuotas.'; $co->resultado = 'ACUERDO_TOTAL';
            $this->em->persist($co);

            $this->em->flush();
            $io->success([
                'Datos sintéticos cargados.',
                "Casos de prueba: {$k1->id} (en trámite), {$k2->id} (revisión de la dirección), {$k3->id} (listo para cierre).",
                'Usuarios (documento): 1000000001 directora · 1000000002 secretaria · 1000000003/06/07 practicantes · 1000000004/08/09 asesores · 1000000005 administrativo.',
            ]);
        });
        return Command::SUCCESS;
    }

    /** Firma manuscrita de ejemplo (JPEG) */
    private function firmaDePrueba(): string
    {
        if (!function_exists('imagecreatetruecolor')) {
            // 1x1 JPEG blanco si la extensión GD no está disponible
            return base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=');
        }
        $im = imagecreatetruecolor(360, 120);
        imagefill($im, 0, 0, imagecolorallocate($im, 255, 255, 255));
        $tinta = imagecolorallocate($im, 20, 40, 120);
        imagesetthickness($im, 3);
        $x0 = 20; $y0 = 70;
        for ($x = 20; $x < 330; $x += 4) {
            $y = (int) (70 + 28 * sin($x / 18) * cos($x / 47));
            imageline($im, $x0, $y0, $x, $y, $tinta);
            [$x0, $y0] = [$x, $y];
        }
        imageline($im, 40, 95, 300, 88, $tinta);
        ob_start();
        imagejpeg($im, null, 85);
        return (string) ob_get_clean();
    }
}
