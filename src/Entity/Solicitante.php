<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Tabla SOLICITANTE (generada a partir del modelo de datos de SIALEG)
#[ORM\Entity]
#[ORM\Table(name: 'SOLICITANTE')]
class Solicitante
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'SEQ_SOLICITANTE', allocationSize: 1, initialValue: 1)]
    #[ORM\Column(name: 'SOLI_ID', type: 'integer')]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: UsuarioSinPrerregistro::class)]
    #[ORM\JoinColumn(name: 'USSP_ID', referencedColumnName: 'USSP_ID', nullable: true)]
    public ?UsuarioSinPrerregistro $usuarioSinPrerregistro = null;

    #[ORM\ManyToOne(targetEntity: TipoDocumento::class)]
    #[ORM\JoinColumn(name: 'TIDO_ID', referencedColumnName: 'TIDO_ID', nullable: false)]
    public TipoDocumento $tipoDocumento;

    #[ORM\ManyToOne(targetEntity: CondicionSocial::class)]
    #[ORM\JoinColumn(name: 'COSO_ID', referencedColumnName: 'COSO_ID', nullable: true)]
    public ?CondicionSocial $condicionSocial = null;

    #[ORM\ManyToOne(targetEntity: GrupoEtnico::class)]
    #[ORM\JoinColumn(name: 'GRET_ID', referencedColumnName: 'GRET_ID', nullable: true)]
    public ?GrupoEtnico $grupoEtnico = null;

    #[ORM\ManyToOne(targetEntity: OrientacionSexual::class)]
    #[ORM\JoinColumn(name: 'ORSE_ID', referencedColumnName: 'ORSE_ID', nullable: true)]
    public ?OrientacionSexual $orientacionSexual = null;

    #[ORM\ManyToOne(targetEntity: IdentidadGenero::class)]
    #[ORM\JoinColumn(name: 'IDGE_ID', referencedColumnName: 'IDGE_ID', nullable: true)]
    public ?IdentidadGenero $identidadGenero = null;

    #[ORM\ManyToOne(targetEntity: EstadoCivil::class)]
    #[ORM\JoinColumn(name: 'ESCI_ID', referencedColumnName: 'ESCI_ID', nullable: true)]
    public ?EstadoCivil $estadoCivil = null;

    #[ORM\ManyToOne(targetEntity: Ocupacion::class)]
    #[ORM\JoinColumn(name: 'OCUP_ID', referencedColumnName: 'OCUP_ID', nullable: true)]
    public ?Ocupacion $ocupacion = null;

    #[ORM\ManyToOne(targetEntity: NivelAcademico::class)]
    #[ORM\JoinColumn(name: 'NIAC_ID', referencedColumnName: 'NIAC_ID', nullable: true)]
    public ?NivelAcademico $nivelAcademico = null;

    #[ORM\ManyToOne(targetEntity: Sexo::class)]
    #[ORM\JoinColumn(name: 'SEXO_ID', referencedColumnName: 'SEXO_ID', nullable: true)]
    public ?Sexo $sexo = null;

    #[ORM\ManyToOne(targetEntity: Municipio::class)]
    #[ORM\JoinColumn(name: 'MUNI_ID', referencedColumnName: 'MUNI_ID', nullable: true)]
    public ?Municipio $municipio = null;

    #[ORM\ManyToOne(targetEntity: Pais::class)]
    #[ORM\JoinColumn(name: 'PAIS_ID', referencedColumnName: 'PAIS_ID', nullable: true)]
    public ?Pais $nacionalidad = null;

    #[ORM\Column(name: 'SOLI_FECHANACIMIENTO', type: 'date_immutable')]
    public \DateTimeImmutable $fechaNacimiento;

    #[ORM\Column(name: 'SOLI_LUGARNACIMIENTO', type: 'string', length: 100, nullable: true)]
    public ?string $lugarNacimiento = null;

    #[ORM\Column(name: 'SOLI_NRODI', type: 'string', length: 15, unique: true)]
    public string $nrodi;

    #[ORM\Column(name: 'SOLI_APELLIDO1', type: 'string', length: 50)]
    public string $apellido1;

    #[ORM\Column(name: 'SOLI_APELLIDO2', type: 'string', length: 50, nullable: true)]
    public ?string $apellido2 = null;

    #[ORM\Column(name: 'SOLI_NOMBRE1', type: 'string', length: 50)]
    public string $nombre1;

    #[ORM\Column(name: 'SOLI_NOMBRE2', type: 'string', length: 50, nullable: true)]
    public ?string $nombre2 = null;

    #[ORM\Column(name: 'SOLI_CELULAR', type: 'string', length: 15)]
    public string $celular;

    #[ORM\Column(name: 'SOLI_EMAIL', type: 'string', length: 320, nullable: true)]
    public ?string $email = null;

    #[ORM\Column(name: 'SOLI_DIRECCION', type: 'string', length: 200, nullable: true)]
    public ?string $direccion = null;

    #[ORM\Column(name: 'SOLI_OTROCONTACTODIR', type: 'string', length: 200, nullable: true)]
    public ?string $otroContactoDireccion = null;

    #[ORM\Column(name: 'SOLI_OTROCONTACTOTEL', type: 'string', length: 15, nullable: true)]
    public ?string $otroContactoTelefono = null;

    #[ORM\Column(name: 'SOLI_OCUPACIONOTRA', type: 'string', length: 100, nullable: true)]
    public ?string $ocupacionOtra = null;

    // País escrito a mano cuando la nacionalidad es «Otro país»
    #[ORM\Column(name: 'SOLI_PAISOTRO', type: 'string', length: 50, nullable: true)]
    public ?string $paisOtro = null;

    // Orientación sexual escrita a mano cuando se elige «Otra»
    #[ORM\Column(name: 'SOLI_ORIENTACIONOTRA', type: 'string', length: 50, nullable: true)]
    public ?string $orientacionOtra = null;

    #[ORM\Column(name: 'SOLI_ESTUDIOSCUAL', type: 'string', length: 100, nullable: true)]
    public ?string $estudiosCual = null;

    #[ORM\Column(name: 'SOLI_GRUPOSISBEN', type: 'string', length: 5, nullable: true)]
    public ?string $grupoSisben = null;

    #[ORM\Column(name: 'SOLI_NROTOTALHIJOS', type: 'string', length: 2, nullable: true)]
    public ?string $nroTotalHijos = null;

    #[ORM\Column(name: 'SOLI_NROHIJMENEDAD', type: 'string', length: 2, nullable: true)]
    public ?string $nroHijosMenores = null;

    #[ORM\Column(name: 'SOLI_INGRESOS', type: 'decimal', precision: 12, scale: 2, nullable: true)]
    public ?string $ingresos = null;

    #[ORM\Column(name: 'SOLI_CABEZAHOGAR', type: 'string', length: 2, nullable: true)]
    public ?string $cabezaHogar = null;

    #[ORM\Column(name: 'SOLI_VICTIMACONFLICTO', type: 'string', length: 2, nullable: true)]
    public ?string $victimaConflicto = null;

    #[ORM\Column(name: 'SOLI_REGISTRADORUV', type: 'string', length: 2, nullable: true)]
    public ?string $registradoRuv = null;

    #[ORM\Column(name: 'SOLI_HECHOVICTIMIZANTE', type: 'string', length: 200, nullable: true)]
    public ?string $hechoVictimizante = null;

    #[ORM\Column(name: 'SOLI_VICTIMAVBG', type: 'string', length: 2, nullable: true)]
    public ?string $victimaVbg = null;

    #[ORM\Column(name: 'SOLI_TIPOVIOLENCIA', type: 'string', length: 100, nullable: true)]
    public ?string $tipoViolencia = null;

    #[ORM\Column(name: 'SOLI_DISCMULTIPLE', type: 'string', length: 100, nullable: true)]
    public ?string $discapacidadMultiple = null;

    #[ORM\Column(name: 'SOLI_FECHAREGI', type: 'datetime_immutable')]
    public \DateTimeImmutable $fechaRegistro;
}
