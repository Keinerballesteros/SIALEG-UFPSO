<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Datos de catálogos (TVM_*, áreas, tipos de audiencia/proceso, despachos) y ajuste de la matriz de permisos.
 */
final class Version20261109230000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Catálogos del consultorio y ajuste de permisos por módulo';
    }

    private function catalogo(string $tabla, string $id, string $nombre, array $filas): void
    {
        foreach ($filas as [$codigo, $texto]) {
            $this->addSql("INSERT INTO $tabla ($id, $nombre) VALUES (:c, :n)", ['c' => $codigo, 'n' => $texto]);
        }
    }

    public function up(Schema $schema): void
    {
        // Tipos de documento (CC ya existe)
        $this->catalogo('TVM_TIPO_DOCUMENTO', 'TIDO_ID', 'TIDO_NOMBRE', [
            ['TI', 'Tarjeta de identidad'], ['CE', 'Cédula de extranjería'], ['PAS', 'Pasaporte'],
            ['PPT', 'Permiso por protección temporal'], ['PEP', 'Permiso especial de permanencia'],
            ['RC', 'Registro civil'], ['NIT', 'NIT'],
        ]);

        $this->catalogo('TVM_PAIS', 'PAIS_ID', 'PAIS_NOMBRE', [
            ['COL', 'Colombia'], ['VEN', 'Venezuela'], ['ECU', 'Ecuador'], ['PER', 'Perú'], ['OTR', 'Otro país'],
        ]);

        foreach ([
            ['05', 'Antioquia'], ['08', 'Atlántico'], ['11', 'Bogotá D.C.'], ['13', 'Bolívar'], ['15', 'Boyacá'],
            ['17', 'Caldas'], ['18', 'Caquetá'], ['19', 'Cauca'], ['20', 'Cesar'], ['23', 'Córdoba'],
            ['25', 'Cundinamarca'], ['27', 'Chocó'], ['41', 'Huila'], ['44', 'La Guajira'], ['47', 'Magdalena'],
            ['50', 'Meta'], ['52', 'Nariño'], ['54', 'Norte de Santander'], ['63', 'Quindío'], ['66', 'Risaralda'],
            ['68', 'Santander'], ['70', 'Sucre'], ['73', 'Tolima'], ['76', 'Valle del Cauca'], ['81', 'Arauca'],
            ['85', 'Casanare'], ['86', 'Putumayo'], ['88', 'San Andrés y Providencia'], ['91', 'Amazonas'],
            ['94', 'Guainía'], ['95', 'Guaviare'], ['97', 'Vaupés'], ['99', 'Vichada'],
        ] as [$id, $nombre]) {
            $this->addSql('INSERT INTO TVM_DEPARTAMENTO (DEPA_ID, PAIS_ID, DEPA_NOMBRE) VALUES (:i, :p, :n)', ['i' => $id, 'p' => 'COL', 'n' => $nombre]);
        }

        // Municipios (código DANE). Norte de Santander completo + municipios cercanos y capitales principales.
        foreach ([
            ['54001', 'Cúcuta'], ['54003', 'Ábrego'], ['54051', 'Arboledas'], ['54099', 'Bochalema'], ['54109', 'Bucarasica'],
            ['54125', 'Cácota'], ['54128', 'Cáchira'], ['54172', 'Chinácota'], ['54174', 'Chitagá'], ['54206', 'Convención'],
            ['54223', 'Cucutilla'], ['54239', 'Durania'], ['54245', 'El Carmen'], ['54250', 'El Tarra'], ['54261', 'El Zulia'],
            ['54313', 'Gramalote'], ['54344', 'Hacarí'], ['54347', 'Herrán'], ['54377', 'Labateca'], ['54385', 'La Esperanza'],
            ['54398', 'La Playa de Belén'], ['54405', 'Los Patios'], ['54418', 'Lourdes'], ['54480', 'Mutiscua'], ['54498', 'Ocaña'],
            ['54518', 'Pamplona'], ['54520', 'Pamplonita'], ['54553', 'Puerto Santander'], ['54599', 'Ragonvalia'],
            ['54660', 'Salazar de las Palmas'], ['54670', 'San Calixto'], ['54673', 'San Cayetano'], ['54680', 'Santiago'],
            ['54720', 'Sardinata'], ['54743', 'Silos'], ['54800', 'Teorama'], ['54810', 'Tibú'], ['54820', 'Toledo'],
            ['54871', 'Villa Caro'], ['54874', 'Villa del Rosario'],
            ['20001', 'Valledupar'], ['20011', 'Aguachica'], ['20310', 'González'], ['20614', 'Río de Oro'], ['20770', 'San Martín'],
            ['68001', 'Bucaramanga'], ['11001', 'Bogotá D.C.'], ['05001', 'Medellín'], ['08001', 'Barranquilla'],
            ['13001', 'Cartagena'], ['76001', 'Cali'],
        ] as [$id, $nombre]) {
            $this->addSql('INSERT INTO TVM_MUNICIPIO (MUNI_ID, DEPA_ID, MUNI_NOMBRE) VALUES (:i, :d, :n)', ['i' => $id, 'd' => substr($id, 0, 2), 'n' => $nombre]);
        }

        $this->catalogo('TVM_CONDICION_SOCIAL', 'COSO_ID', 'COSO_NOMBRE', [
            ['E1', 'Estrato 1'], ['E2', 'Estrato 2'], ['E3', 'Estrato 3'], ['E4', 'Estrato 4'], ['E5', 'Estrato 5'],
            ['E6', 'Estrato 6'], ['SE', 'Sin estratificar'],
        ]);
        $this->catalogo('TVM_DISCAPACIDAD', 'DISC_ID', 'DISC_NOMBRE', [
            ['FIS', 'Física'], ['AUD', 'Auditiva'], ['PSI', 'Psicosocial'], ['VIS', 'Visual'], ['INT', 'Intelectual'], ['SEN', 'Sensorial'],
        ]);
        $this->catalogo('TVM_GRUPO_ETNICO', 'GRET_ID', 'GRET_NOMBRE', [
            ['NIN', 'Ninguno'], ['IND', 'Indígena'], ['AFR', 'Afrodescendiente'], ['ROM', 'Rom'], ['RAI', 'Raizal'], ['PAL', 'Palenquero'],
        ]);
        $this->catalogo('TVM_ORIENTACION_SEXUAL', 'ORSE_ID', 'ORSE_NOMBRE', [
            ['HET', 'Heterosexual'], ['HOM', 'Homosexual'], ['BIS', 'Bisexual'], ['OTR', 'Otra'], ['NSR', 'Prefiere no decirlo'],
        ]);
        $this->catalogo('TVM_IDENTIDAD_GENERO', 'IDGE_ID', 'IDGE_NOMBRE', [
            ['CIS', 'Cisgénero'], ['NBI', 'No binario'], ['TRA', 'Transgénero'], ['NSR', 'Prefiere no decirlo'],
        ]);
        $this->catalogo('TVM_ESTADO_CIVIL', 'ESCI_ID', 'ESCI_NOMBRE', [
            ['SOL', 'Soltero(a)'], ['CAS', 'Casado(a)'], ['UMH', 'Unión marital de hecho'], ['SEP', 'Separado(a)'],
            ['DIV', 'Divorciado(a)'], ['VIU', 'Viudo(a)'],
        ]);
        $this->catalogo('TVM_SEXO', 'SEXO_ID', 'SEXO_NOMBRE', [['F', 'Femenino'], ['M', 'Masculino'], ['I', 'Intersexual']]);
        $this->catalogo('TVM_POBLACION', 'POBL_ID', 'POBL_NOMBRE', [
            ['DIS', 'Persona en condición de discapacidad'], ['MIG', 'Población migrante'],
            ['VCA', 'Población víctima del conflicto armado'], ['ETN', 'Población indígena, afrodescendiente, ROM'],
            ['AMY', 'Población adulta mayor'], ['GES', 'Población en gestación o lactancia'],
        ]);
        $this->catalogo('OCUPACION', 'OCUP_ID', 'OCUP_NOMBRE', [
            ['EMP', 'Empleado'], ['IND', 'Independiente'], ['DES', 'Desempleado'], ['HOG', 'Hogar'],
            ['EST', 'Estudiante'], ['PEN', 'Pensionado'], ['OTR', 'Otro'],
        ]);
        $this->catalogo('NIVEL_ACADEMICO', 'NIAC_ID', 'NIAC_NOMBRE', [
            ['NIN', 'Ninguno'], ['PRI', 'Primaria'], ['SEC', 'Secundaria'], ['TEC', 'Técnico o tecnológico'],
            ['UNI', 'Universitaria'], ['POS', 'Posgrado'], ['OTR', 'Otro'],
        ]);
        $this->catalogo('AREA_DERECHO', 'ARDE_ID', 'ARDE_NOMBRE', [
            ['CIV', 'Civil'], ['FAM', 'Familia'], ['PEN', 'Penal'], ['LAB', 'Laboral'], ['PUB', 'Público'],
        ]);
        $this->catalogo('TIPO_REPRESENTANTE', 'TREP_ID', 'TREP_NOMBRE', [
            ['LEG', 'Representante legal'], ['SUP', 'Representante legal suplente'], ['APO', 'Apoderado(a)'],
        ]);
        $this->catalogo('TIPO_AUDIENCIA', 'TIAU_ID', 'TIAU_DESCRIPCION', [
            ['CON', 'Audiencia de conciliación'], ['INI', 'Audiencia inicial'], ['IJU', 'Audiencia de instrucción y juzgamiento'],
            ['PRU', 'Audiencia de pruebas'], ['FAL', 'Audiencia de alegatos y fallo'], ['IMP', 'Audiencia de imputación de cargos'],
            ['ACU', 'Audiencia de acusación'], ['OTR', 'Otra audiencia o diligencia'],
        ]);
        $this->catalogo('TIPO_PROCESO', 'TIPR_ID', 'TIPR_DESCRIPCION', [
            ['TUT', 'Acción de tutela'], ['DPE', 'Derecho de petición'], ['VER', 'Proceso verbal'], ['VSU', 'Proceso verbal sumario'],
            ['EJE', 'Proceso ejecutivo'], ['ORD', 'Proceso ordinario laboral'], ['ALI', 'Fijación de cuota alimentaria'],
            ['DIV', 'Divorcio / cesación de efectos civiles'], ['PEN', 'Proceso penal'], ['NUL', 'Nulidad y restablecimiento del derecho'],
            ['REP', 'Reparación directa'], ['OTR', 'Otro'],
        ]);

        // Despachos judiciales de Ocaña (los correos son de ejemplo: actualízalos con los reales)
        foreach ([
            ['J001', 'Juzgado Primero Civil Municipal de Ocaña', ['CIV']],
            ['J002', 'Juzgado Segundo Civil Municipal de Ocaña', ['CIV']],
            ['J003', 'Juzgado Primero Promiscuo de Familia de Ocaña', ['FAM']],
            ['J004', 'Juzgado Primero Penal Municipal con Función de Control de Garantías de Ocaña', ['PEN']],
            ['J005', 'Juzgado Laboral del Circuito de Ocaña', ['LAB']],
            ['J006', 'Juzgado Civil del Circuito de Ocaña (constitucional)', ['CIV', 'PUB']],
            ['J007', 'Juzgado Administrativo del Circuito de Ocaña', ['PUB']],
        ] as $i => [$id, $nombre, $areas]) {
            $this->addSql('INSERT INTO DESPACHO_JUDICIAL (DEJU_ID, MUNI_ID, DEJU_NOMBRE, DEJU_DIRECCION, DEJU_TELEFONO, DEJU_EMAIL)
                VALUES (:i, :m, :n, :d, :t, :e)', [
                'i' => $id, 'm' => '54498', 'n' => $nombre, 'd' => 'Palacio de Justicia, Ocaña, Norte de Santander',
                't' => '6075690' . ($i + 10), 'e' => strtolower($id) . '.ocana@despachos.example.test',
            ]);
            foreach ($areas as $area) {
                $this->addSql('INSERT INTO AREA_DERECHO_DESPACHO_JUDICIAL (ARDE_ID, DEJU_ID) VALUES (:a, :d)', ['a' => $area, 'd' => $id]);
            }
        }

        // El director registra al personal nuevo (código 034XXXX para estudiantes, 7 dígitos para administrativos)
        $this->addSql("UPDATE ACCESO_MODULO SET PERM_ID = '15' WHERE ACCE_ID = 'COO' AND MODU_ID = 'PERSONAL'");
        // La secretaria también consulta las audiencias programadas (agenda del consultorio)
        $this->addSql("INSERT INTO ACCESO_MODULO (ACCE_ID, MODU_ID, PERM_ID) VALUES ('SEC', 'AUDIENCIAS', '4')");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("DELETE FROM ACCESO_MODULO WHERE ACCE_ID = 'SEC' AND MODU_ID = 'AUDIENCIAS'");
        $this->addSql("UPDATE ACCESO_MODULO SET PERM_ID = '7' WHERE ACCE_ID = 'COO' AND MODU_ID = 'PERSONAL'");
        foreach (['AREA_DERECHO_DESPACHO_JUDICIAL', 'DESPACHO_JUDICIAL', 'TIPO_PROCESO', 'TIPO_AUDIENCIA', 'TIPO_REPRESENTANTE',
                     'AREA_DERECHO', 'NIVEL_ACADEMICO', 'OCUPACION', 'TVM_POBLACION', 'TVM_SEXO', 'TVM_ESTADO_CIVIL',
                     'TVM_IDENTIDAD_GENERO', 'TVM_ORIENTACION_SEXUAL', 'TVM_GRUPO_ETNICO', 'TVM_DISCAPACIDAD',
                     'TVM_CONDICION_SOCIAL', 'TVM_MUNICIPIO', 'TVM_DEPARTAMENTO', 'TVM_PAIS'] as $t) {
            $this->addSql("DELETE FROM $t");
        }
        $this->addSql("DELETE FROM TVM_TIPO_DOCUMENTO WHERE TIDO_ID <> 'CC'");
    }
}
