<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Tabla REGISTRO_ELIMINACION: deja constancia de todo lo que se elimina (qué, quién, fecha y hora)
 * y guarda una copia de los datos eliminados en JSON por si hay que reconstruirlos.
 */
#[ORM\Entity]
#[ORM\Table(name: 'REGISTRO_ELIMINACION')]
#[ORM\Index(name: 'IDX_REEL_CASO', columns: ['CASO_RADICADO'])]
#[ORM\Index(name: 'IDX_REEL_SOLI', columns: ['SOLI_ID'])]
class RegistroEliminacion
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_REGISTRO_ELIMINACION', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'REEL_ID', type: 'integer')]
    public ?int $id = null;

    // Sin llave foránea a propósito: el registro se conserva aunque el caso o el solicitante cambien
    #[ORM\Column(name: 'CASO_RADICADO', type: 'string', length: 20, nullable: true)]
    public ?string $caso = null;

    #[ORM\Column(name: 'SOLI_ID', type: 'integer', nullable: true)]
    public ?int $solicitante = null;

    // ACTUACION, AUDIENCIA, CONCILIACION, ANEXO, PROCESO, CONSULTA, CONTRAPARTE
    #[ORM\Column(name: 'REEL_TIPO', type: 'string', length: 20)]
    public string $tipo;

    // Identificador del registro eliminado
    #[ORM\Column(name: 'REEL_REFERENCIA', type: 'string', length: 50)]
    public string $referencia;

    #[ORM\Column(name: 'REEL_DESCRIPCION', type: 'string', length: 1000)]
    public string $descripcion;

    // Copia de los datos eliminados (JSON)
    #[ORM\Column(name: 'REEL_DATOS', type: 'text', nullable: true)]
    public ?string $datos = null;

    #[ORM\Column(name: 'REEL_CODIGOUNI', type: 'string', length: 7)]
    public string $codigoUni;

    #[ORM\Column(name: 'REEL_NOMBRE', type: 'string', length: 200)]
    public string $nombre;

    #[ORM\Column(name: 'REEL_FECHA', type: 'datetime_immutable')]
    public \DateTimeImmutable $fecha;
}
