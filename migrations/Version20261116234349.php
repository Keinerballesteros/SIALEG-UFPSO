<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261116234349 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Opción Otro en proceso, despacho, audiencia y solicitante; radicado judicial de 50; solicitudes de cambio de área; permisos de asesores';
    }

    public function up(Schema $schema): void
    {
        // Primero la tabla padre: el radicado judicial pasa de 30 a 50 caracteres y el despacho puede ser «Otro»
        $this->addSql('ALTER TABLE PROCESO MODIFY (PROC_RADICADO VARCHAR2(50) DEFAULT NULL, DEJU_ID VARCHAR2(4) DEFAULT NULL NULL)');
        $this->addSql('ALTER TABLE ACTUACION_ADICIONAL_PROCESO MODIFY (PROC_RADICADO VARCHAR2(50) DEFAULT NULL)');
        $this->addSql('ALTER TABLE ANEXO MODIFY (PROC_RADICADO VARCHAR2(50) DEFAULT NULL)');
        $this->addSql('ALTER TABLE AUDIENCIA ADD (AUDI_TIPOOTRO VARCHAR2(200) DEFAULT NULL NULL)');
        $this->addSql('ALTER TABLE AUDIENCIA MODIFY (PROC_RADICADO VARCHAR2(50) DEFAULT NULL)');
        $this->addSql('ALTER TABLE CAMBIO_AREA_CASO ADD (CAAC_ESTADO VARCHAR2(15) DEFAULT \'PENDIENTE\' NOT NULL, CAAC_FECHARESPUESTA TIMESTAMP(0) DEFAULT NULL NULL, CAAC_OBSERVACIONES VARCHAR2(1500) DEFAULT NULL NULL, PRAC_ID NUMBER(10) DEFAULT NULL NULL, ASES_ID NUMBER(10) DEFAULT NULL NULL)');
        $this->addSql('ALTER TABLE CAMBIO_AREA_CASO MODIFY (COOR_ID NUMBER(10) DEFAULT NULL NULL)');
        $this->addSql('ALTER TABLE CAMBIO_AREA_CASO ADD CONSTRAINT FK_2A68CD4F24270157 FOREIGN KEY (PRAC_ID) REFERENCES PRACTICANTE (PRAC_ID) NOT DEFERRABLE');
        $this->addSql('ALTER TABLE CAMBIO_AREA_CASO ADD CONSTRAINT FK_2A68CD4F8B4BB4D7 FOREIGN KEY (ASES_ID) REFERENCES ASESOR (ASES_ID) NOT DEFERRABLE');
        $this->addSql('CREATE INDEX IDX_2A68CD4F24270157 ON CAMBIO_AREA_CASO (PRAC_ID)');
        $this->addSql('CREATE INDEX IDX_2A68CD4F8B4BB4D7 ON CAMBIO_AREA_CASO (ASES_ID)');
        $this->addSql('ALTER TABLE PROCESO ADD (PROC_DESPACHOOTRO VARCHAR2(500) DEFAULT NULL NULL, PROC_TIPOOTRO VARCHAR2(100) DEFAULT NULL NULL)');
        $this->addSql('ALTER TABLE SOLICITANTE ADD (SOLI_PAISOTRO VARCHAR2(50) DEFAULT NULL NULL, SOLI_ORIENTACIONOTRA VARCHAR2(50) DEFAULT NULL NULL)');

        // Los cambios de área registrados antes de esta versión ya estaban aplicados por la dirección
        $this->addSql("UPDATE CAMBIO_AREA_CASO SET CAAC_ESTADO = 'APROBADO', CAAC_FECHARESPUESTA = CAAC_FECHA WHERE COOR_ID IS NOT NULL");

        // Asesores: las audiencias pasan a solo lectura y pueden consultar el módulo Estudiantes
        $this->addSql("UPDATE ACCESO_MODULO SET PERM_ID = '4' WHERE ACCE_ID = 'ASE' AND MODU_ID = 'AUDIENCIAS'");
        $this->addSql("INSERT INTO ACCESO_MODULO (ACCE_ID, MODU_ID, PERM_ID) VALUES ('ASE', 'ESTUDIANTES', '4')");
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE ACTUACION_ADICIONAL_PROCESO MODIFY (PROC_RADICADO VARCHAR2(30) DEFAULT NULL)');
        $this->addSql('ALTER TABLE ANEXO MODIFY (PROC_RADICADO VARCHAR2(30) DEFAULT NULL)');
        $this->addSql('ALTER TABLE AUDIENCIA MODIFY (PROC_RADICADO VARCHAR2(30) DEFAULT NULL)');
        $this->addSql('ALTER TABLE AUDIENCIA DROP (AUDI_TIPOOTRO)');
        $this->addSql('ALTER TABLE CAMBIO_AREA_CASO DROP CONSTRAINT FK_2A68CD4F24270157');
        $this->addSql('ALTER TABLE CAMBIO_AREA_CASO DROP CONSTRAINT FK_2A68CD4F8B4BB4D7');
        $this->addSql('DROP INDEX IDX_2A68CD4F24270157');
        $this->addSql('DROP INDEX IDX_2A68CD4F8B4BB4D7');
        $this->addSql('ALTER TABLE CAMBIO_AREA_CASO MODIFY (COOR_ID NUMBER(10) NOT NULL)');
        $this->addSql('ALTER TABLE CAMBIO_AREA_CASO DROP (CAAC_ESTADO, CAAC_FECHARESPUESTA, CAAC_OBSERVACIONES, PRAC_ID, ASES_ID)');
        $this->addSql('ALTER TABLE PROCESO MODIFY (PROC_RADICADO VARCHAR2(30) DEFAULT NULL, DEJU_ID VARCHAR2(4) NOT NULL)');
        $this->addSql('ALTER TABLE PROCESO DROP (PROC_DESPACHOOTRO, PROC_TIPOOTRO)');
        $this->addSql('ALTER TABLE SOLICITANTE DROP (SOLI_PAISOTRO, SOLI_ORIENTACIONOTRA)');
    }
}
