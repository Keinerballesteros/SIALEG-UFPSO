<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261214180000 extends AbstractMigration
{
    private const JORNADAS = ['M' => ['08:00', '12:00'], 'T' => ['14:00', '18:00'], 'N' => ['18:00', '22:00']];
    // Orden del menú pedido por la dirección (los demás roles ven el mismo orden con sus módulos)
    private const ORDEN = ['PERFIL', 'HORARIO', 'CALENDARIO', 'SOLICITANTES', 'CONSULTAS', 'ENTREVISTAS', 'CASOS', 'AUDIENCIAS', 'CONVENIO', 'MICONVENIO', 'ESTADISTICAS', 'PERSONAL', 'ESTUDIANTES', 'PROFESORES'];
    private const ORDEN_ANTERIOR = ['PERFIL', 'SOLICITANTES', 'CONSULTAS', 'ENTREVISTAS', 'CASOS', 'AUDIENCIAS', 'CALENDARIO', 'PERSONAL', 'ESTADISTICAS', 'ESTUDIANTES', 'PROFESORES', 'CONVENIO', 'MICONVENIO'];

    public function getDescription(): string
    {
        return 'Módulo Horario de la directora: turnos editables (día, hora de inicio y fin, cupo), inscripción abierta o cerrada y orden del menú';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE SEQUENCE SEQ_TURNO_HORARIO START WITH 1 MINVALUE 1 INCREMENT BY 1');
        $this->addSql('CREATE TABLE TURNO_HORARIO (TUHO_ID NUMBER(10) NOT NULL, TUHO_DIA NUMBER(1) NOT NULL, TUHO_INICIO VARCHAR2(5) NOT NULL, TUHO_FIN VARCHAR2(5) NOT NULL, TUHO_CUPO NUMBER(3) NOT NULL, PRIMARY KEY (TUHO_ID))');
        $this->addSql('CREATE TABLE CONFIGURACION (CONF_CLAVE VARCHAR2(40) NOT NULL, CONF_VALOR VARCHAR2(200) NOT NULL, PRIMARY KEY (CONF_CLAVE))');
        $this->addSql("INSERT INTO CONFIGURACION (CONF_CLAVE, CONF_VALOR) VALUES ('HORARIO_ABIERTO', '1')");

        // Los turnos que existían (tres jornadas de lunes a viernes, cupo 8) pasan a ser turnos editables
        foreach (range(1, 5) as $dia) {
            foreach (self::JORNADAS as [$ini, $fin]) {
                $this->addSql("INSERT INTO TURNO_HORARIO (TUHO_ID, TUHO_DIA, TUHO_INICIO, TUHO_FIN, TUHO_CUPO) VALUES (SEQ_TURNO_HORARIO.NEXTVAL, $dia, '$ini', '$fin', 8)");
            }
        }
        // Cada estudiante conserva su turno
        $this->addSql('CREATE TABLE HORARIO_PRACTICANTE_N (PRAC_ID NUMBER(10) NOT NULL, TUHO_ID NUMBER(10) NOT NULL)');
        $this->addSql("INSERT INTO HORARIO_PRACTICANTE_N (PRAC_ID, TUHO_ID)
            SELECT h.PRAC_ID, MIN(t.TUHO_ID) FROM HORARIO_PRACTICANTE h
              JOIN TURNO_HORARIO t ON t.TUHO_DIA = h.HOPR_DIA AND t.TUHO_INICIO = DECODE(h.HOPR_JORNADA, 'M', '08:00', 'T', '14:00', '18:00')
             GROUP BY h.PRAC_ID");
        $this->addSql('DROP TABLE HORARIO_PRACTICANTE CASCADE CONSTRAINTS');
        $this->addSql('ALTER TABLE HORARIO_PRACTICANTE_N RENAME TO HORARIO_PRACTICANTE');
        $this->addSql('ALTER TABLE HORARIO_PRACTICANTE ADD CONSTRAINT PK_HORARIO_PRACTICANTE PRIMARY KEY (PRAC_ID)');
        $this->addSql('CREATE INDEX IDX_HOPR_TURNO ON HORARIO_PRACTICANTE (TUHO_ID)');
        $this->addSql('ALTER TABLE HORARIO_PRACTICANTE ADD CONSTRAINT FK_HOPR_PRACTICANTE FOREIGN KEY (PRAC_ID) REFERENCES PRACTICANTE (PRAC_ID) NOT DEFERRABLE');
        $this->addSql('ALTER TABLE HORARIO_PRACTICANTE ADD CONSTRAINT FK_HOPR_TURNO FOREIGN KEY (TUHO_ID) REFERENCES TURNO_HORARIO (TUHO_ID) NOT DEFERRABLE');

        // Módulo solo para la directora
        $this->addSql("INSERT INTO TVM_MODULO (MODU_ID, MODU_DESCRIPCION, MODU_URL, MODU_ICONCARACTER, MODU_ORDEN) VALUES ('HORARIO', 'Horario', '/horario', 'clock', 2)");
        $this->addSql("INSERT INTO ACCESO_MODULO (ACCE_ID, MODU_ID, PERM_ID) VALUES ('COO', 'HORARIO', '15')");
        foreach (self::ORDEN as $i => $m) $this->addSql("UPDATE TVM_MODULO SET MODU_ORDEN = " . ($i + 1) . " WHERE MODU_ID = '$m'");
    }

    public function down(Schema $schema): void
    {
        foreach (self::ORDEN_ANTERIOR as $i => $m) $this->addSql("UPDATE TVM_MODULO SET MODU_ORDEN = " . ($i + 1) . " WHERE MODU_ID = '$m'");
        $this->addSql("DELETE FROM ACCESO_MODULO WHERE MODU_ID = 'HORARIO'");
        $this->addSql("DELETE FROM TVM_MODULO WHERE MODU_ID = 'HORARIO'");
        // Vuelve a jornadas fijas: cada turno cae en la jornada de su hora de inicio
        $this->addSql('CREATE TABLE HORARIO_PRACTICANTE_V (PRAC_ID NUMBER(10) NOT NULL, HOPR_DIA NUMBER(10) NOT NULL, HOPR_JORNADA VARCHAR2(1) NOT NULL, PRIMARY KEY (PRAC_ID, HOPR_DIA, HOPR_JORNADA))');
        $this->addSql("INSERT INTO HORARIO_PRACTICANTE_V SELECT h.PRAC_ID, t.TUHO_DIA, CASE WHEN t.TUHO_INICIO < '13:00' THEN 'M' WHEN t.TUHO_INICIO < '18:00' THEN 'T' ELSE 'N' END
            FROM HORARIO_PRACTICANTE h JOIN TURNO_HORARIO t ON t.TUHO_ID = h.TUHO_ID");
        $this->addSql('DROP TABLE HORARIO_PRACTICANTE CASCADE CONSTRAINTS');
        $this->addSql('ALTER TABLE HORARIO_PRACTICANTE_V RENAME TO HORARIO_PRACTICANTE');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_TURNO_POR_PRACTICANTE ON HORARIO_PRACTICANTE (PRAC_ID)');
        $this->addSql('ALTER TABLE HORARIO_PRACTICANTE ADD CONSTRAINT FK_HOPR_PRACTICANTE FOREIGN KEY (PRAC_ID) REFERENCES PRACTICANTE (PRAC_ID) NOT DEFERRABLE');
        $this->addSql('DROP TABLE TURNO_HORARIO');
        $this->addSql('DROP SEQUENCE SEQ_TURNO_HORARIO');
        $this->addSql('DROP TABLE CONFIGURACION');
    }
}
