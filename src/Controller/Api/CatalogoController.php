<?php
namespace App\Controller\Api;

use App\Service\Anexos;
use App\Service\Casos;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Todas las listas desplegables de los formularios en una sola petición.
 */
class CatalogoController extends ApiBase
{
    public function __construct(private Connection $db) {}

    #[Route('/api/catalogos', methods: ['GET'])]
    public function __invoke(): JsonResponse
    {
        $this->usuario();
        $q = fn (string $sql) => $this->db->fetchAllAssociative($sql);

        $r = $this->json([
            'tiposDocumento' => $q('SELECT TIDO_ID AS "id", TIDO_NOMBRE AS "nombre" FROM TVM_TIPO_DOCUMENTO ORDER BY CASE TIDO_ID WHEN \'CC\' THEN 0 ELSE 1 END, TIDO_NOMBRE'),
            'paises' => $q('SELECT PAIS_ID AS "id", PAIS_NOMBRE AS "nombre" FROM TVM_PAIS ORDER BY CASE PAIS_ID WHEN \'COL\' THEN 0 WHEN \'OTR\' THEN 2 ELSE 1 END, PAIS_NOMBRE'),
            'departamentos' => $q('SELECT DEPA_ID AS "id", DEPA_NOMBRE AS "nombre" FROM TVM_DEPARTAMENTO ORDER BY DEPA_NOMBRE'),
            'municipios' => $q('SELECT m.MUNI_ID AS "id", m.MUNI_NOMBRE AS "nombre", m.DEPA_ID AS "departamento", d.DEPA_NOMBRE AS "departamentoNombre"
                                  FROM TVM_MUNICIPIO m JOIN TVM_DEPARTAMENTO d ON d.DEPA_ID = m.DEPA_ID
                                 ORDER BY CASE m.MUNI_ID WHEN \'54498\' THEN 0 ELSE 1 END, m.MUNI_NOMBRE'),
            'estratos' => $q('SELECT COSO_ID AS "id", COSO_NOMBRE AS "nombre" FROM TVM_CONDICION_SOCIAL ORDER BY COSO_ID'),
            'discapacidades' => $q('SELECT DISC_ID AS "id", DISC_NOMBRE AS "nombre" FROM TVM_DISCAPACIDAD ORDER BY DISC_NOMBRE'),
            'gruposEtnicos' => $q('SELECT GRET_ID AS "id", GRET_NOMBRE AS "nombre" FROM TVM_GRUPO_ETNICO ORDER BY CASE GRET_ID WHEN \'NIN\' THEN 0 ELSE 1 END, GRET_NOMBRE'),
            'orientaciones' => $q('SELECT ORSE_ID AS "id", ORSE_NOMBRE AS "nombre" FROM TVM_ORIENTACION_SEXUAL ORDER BY ORSE_NOMBRE'),
            'identidadesGenero' => $q('SELECT IDGE_ID AS "id", IDGE_NOMBRE AS "nombre" FROM TVM_IDENTIDAD_GENERO ORDER BY IDGE_NOMBRE'),
            'estadosCiviles' => $q('SELECT ESCI_ID AS "id", ESCI_NOMBRE AS "nombre" FROM TVM_ESTADO_CIVIL ORDER BY ESCI_NOMBRE'),
            'sexos' => $q('SELECT SEXO_ID AS "id", SEXO_NOMBRE AS "nombre" FROM TVM_SEXO ORDER BY SEXO_NOMBRE'),
            'poblaciones' => $q('SELECT POBL_ID AS "id", POBL_NOMBRE AS "nombre" FROM TVM_POBLACION ORDER BY POBL_NOMBRE'),
            'ocupaciones' => $q('SELECT OCUP_ID AS "id", OCUP_NOMBRE AS "nombre" FROM OCUPACION ORDER BY OCUP_NOMBRE'),
            'nivelesAcademicos' => $q('SELECT NIAC_ID AS "id", NIAC_NOMBRE AS "nombre" FROM NIVEL_ACADEMICO ORDER BY NIAC_ID'),
            'areas' => $q('SELECT ARDE_ID AS "id", ARDE_NOMBRE AS "nombre" FROM AREA_DERECHO ORDER BY ARDE_NOMBRE'),
            'tiposRepresentante' => $q('SELECT TREP_ID AS "id", TREP_NOMBRE AS "nombre" FROM TIPO_REPRESENTANTE ORDER BY TREP_NOMBRE'),
            'tiposAudiencia' => $q('SELECT TIAU_ID AS "id", TIAU_DESCRIPCION AS "nombre" FROM TIPO_AUDIENCIA ORDER BY CASE TIAU_ID WHEN \'OTR\' THEN 1 ELSE 0 END, TIAU_DESCRIPCION'),
            'tiposProceso' => $q('SELECT TIPR_ID AS "id", TIPR_DESCRIPCION AS "nombre" FROM TIPO_PROCESO ORDER BY CASE TIPR_ID WHEN \'OTR\' THEN 1 ELSE 0 END, TIPR_DESCRIPCION'),
            'despachos' => $q('SELECT d.DEJU_ID AS "id", d.DEJU_NOMBRE AS "nombre", m.MUNI_NOMBRE AS "municipio",
                                      (SELECT LISTAGG(x.ARDE_ID, \',\') WITHIN GROUP (ORDER BY x.ARDE_ID) FROM AREA_DERECHO_DESPACHO_JUDICIAL x WHERE x.DEJU_ID = d.DEJU_ID) AS "areas"
                                 FROM DESPACHO_JUDICIAL d JOIN TVM_MUNICIPIO m ON m.MUNI_ID = d.MUNI_ID ORDER BY d.DEJU_NOMBRE'),
            'tiposAnexo' => array_map(fn ($k, $v) => ['id' => $k, 'nombre' => $v], array_keys(Anexos::TIPOS), Anexos::TIPOS),
            'estadosCaso' => array_map(fn ($k, $v) => ['id' => $k, 'nombre' => $v], array_keys(Casos::ETIQUETAS), Casos::ETIQUETAS),
        ]);
        $r->setPrivate();
        $r->setMaxAge(300);
        return $r;
    }
}
