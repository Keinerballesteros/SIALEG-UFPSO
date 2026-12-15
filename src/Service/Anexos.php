<?php
namespace App\Service;

use App\Entity\Anexo;
use App\Security\SialegUser;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Evidencias y documentos del expediente: PDF, Word, imágenes, audios, videos...
 */
final class Anexos
{
    public const MAX_BYTES = 60 * 1024 * 1024;

    public const TIPOS = [
        'EVIDENCIA' => 'Evidencia / prueba',
        'DOCUMENTO_IDENTIDAD' => 'Documento de identidad',
        'SISBEN' => 'Certificado SISBÉN',
        'RUV' => 'Certificado RUV',
        'PPT' => 'Permiso por protección temporal',
        'DERECHO_PETICION' => 'Derecho de petición',
        'RESPUESTA' => 'Respuesta de entidad',
        'DEMANDA' => 'Demanda / tutela / escrito',
        'PODER' => 'Poder',
        'ACTA_AUDIENCIA' => 'Acta o grabación de audiencia',
        'CONSTANCIA_CONCILIACION' => 'Acta / constancia de conciliación',
        'ACTUACION' => 'Soporte de actuación',
        'NOTIFICACION_CIERRE' => 'Prueba de notificación de cierre',
        'OTRO' => 'Otro',
    ];

    private const MIMES = [
        'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-powerpoint', 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'text/plain', 'application/zip', 'application/x-zip-compressed', 'application/octet-stream',
    ];

    public function __construct(private EntityManagerInterface $em, private Connection $db) {}

    /**
     * @param array<string, object|null> $vinculos caso, solicitante, audiencia, conciliacion, actuacion, cierre, proceso
     */
    public function guardar(UploadedFile $archivo, SialegUser $u, string $tipo, string $descripcion, array $vinculos): Anexo
    {
        $mime = $this->validar($archivo);

        $a = new Anexo();
        foreach ($vinculos as $prop => $obj) {
            $a->$prop = $obj;
        }
        $a->tipo = array_key_exists($tipo, self::TIPOS) ? $tipo : 'OTRO';
        $a->descripcion = mb_substr(trim($descripcion) ?: $archivo->getClientOriginalName(), 0, 500);
        $a->nombreArchivo = mb_substr($archivo->getClientOriginalName(), 0, 255);
        $a->mime = $mime;
        $a->tamano = (int) $archivo->getSize();
        $a->archivo = (string) file_get_contents($archivo->getPathname());
        $a->fechaRegistro = new \DateTimeImmutable();
        $a->subidoPor = $u->codigoUni;
        $this->em->persist($a);
        return $a;
    }

    /** Comprueba tamaño y tipo del archivo. @return string tipo MIME */
    public function validar(UploadedFile $archivo): string
    {
        if (!$archivo->isValid()) {
            throw new UnprocessableEntityHttpException('El archivo no se pudo subir: ' . $archivo->getErrorMessage());
        }
        if ($archivo->getSize() > self::MAX_BYTES) {
            throw new UnprocessableEntityHttpException('El archivo supera el tamaño máximo de 60 MB.');
        }
        $mime = $archivo->getMimeType() ?: 'application/octet-stream';
        $permitido = in_array($mime, self::MIMES, true) || preg_match('#^(image|audio|video)/#', $mime);
        if (!$permitido) {
            throw new UnprocessableEntityHttpException("Tipo de archivo no permitido ($mime).");
        }
        return $mime;
    }

    /** @return array{nombre: string, mime: string, contenido: string, caso: ?string, solicitante: ?int, subidoPor: string} */
    public function leer(int $id): array
    {
        $r = $this->db->fetchAssociative(
            'SELECT ANEX_NOMBREARCHIVO, ANEX_MIME, ANEX_ARCHIVO, CASO_RADICADO, SOLI_ID, ANEX_SUBIDOPOR FROM ANEXO WHERE ANEX_ID = :i', ['i' => $id]
        ) ?: throw new NotFoundHttpException('Anexo no encontrado.');
        return ['nombre' => $r['ANEX_NOMBREARCHIVO'], 'mime' => $r['ANEX_MIME'], 'contenido' => (string) $r['ANEX_ARCHIVO'],
            'caso' => $r['CASO_RADICADO'], 'solicitante' => $r['SOLI_ID'] ? (int) $r['SOLI_ID'] : null, 'subidoPor' => $r['ANEX_SUBIDOPOR']];
    }

    /** Metadatos (sin el binario) de los anexos que cumplan la condición */
    public function listar(string $donde, array $params): array
    {
        return $this->db->fetchAllAssociative(
            "SELECT ANEX_ID AS \"id\", ANEX_TIPO AS \"tipo\", ANEX_DESCRIPCION AS \"descripcion\", ANEX_NOMBREARCHIVO AS \"nombre\",
                    ANEX_MIME AS \"mime\", ANEX_TAMANO AS \"tamano\", ANEX_FECHAREGI AS \"fecha\", ANEX_SUBIDOPOR AS \"subidoPor\",
                    AUDI_ID AS \"audienciaId\", CONC_ID AS \"conciliacionId\", AAPR_ID AS \"actuacionId\", CICA_ID AS \"cierreId\"
               FROM ANEXO WHERE ($donde) AND ANEX_ELIMINADO = 0 ORDER BY ANEX_FECHAREGI DESC",
            $params
        );
    }
}
