<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261117000304 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Papelera de anexos, registro de eliminaciones, acceso Coordinador(a) y entrevistas solo para practicantes';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE SEQUENCE SEQ_REGISTRO_ELIMINACION START WITH 1 MINVALUE 1 INCREMENT BY 1');
        $this->addSql('CREATE TABLE REGISTRO_ELIMINACION (REEL_ID NUMBER(10) NOT NULL, CASO_RADICADO VARCHAR2(20) DEFAULT NULL NULL, SOLI_ID NUMBER(10) DEFAULT NULL NULL, REEL_TIPO VARCHAR2(20) NOT NULL, REEL_REFERENCIA VARCHAR2(50) NOT NULL, REEL_DESCRIPCION VARCHAR2(1000) NOT NULL, REEL_DATOS CLOB DEFAULT NULL NULL, REEL_CODIGOUNI VARCHAR2(7) NOT NULL, REEL_NOMBRE VARCHAR2(200) NOT NULL, REEL_FECHA TIMESTAMP(0) NOT NULL, PRIMARY KEY (REEL_ID))');
        $this->addSql('CREATE INDEX IDX_REEL_CASO ON REGISTRO_ELIMINACION (CASO_RADICADO)');
        $this->addSql('CREATE INDEX IDX_REEL_SOLI ON REGISTRO_ELIMINACION (SOLI_ID)');
        $this->addSql('ALTER TABLE ANEXO ADD (ANEX_ELIMINADO NUMBER(1) DEFAULT 0 NOT NULL, ANEX_FECHAELIMINACION TIMESTAMP(0) DEFAULT NULL NULL, ANEX_ELIMINADOPOR VARCHAR2(7) DEFAULT NULL NULL)');

        // Solo los practicantes registran entrevistas y consultas: la dirección revisa/aprueba (6 = ver y editar)
        $this->addSql("UPDATE ACCESO_MODULO SET PERM_ID = '6' WHERE ACCE_ID = 'COO' AND MODU_ID = 'ENTREVISTAS'");

        // Nuevo acceso Coordinador(a): mismas funciones y módulos que la dirección
        $this->addSql("INSERT INTO TVM_ACCESO (ACCE_ID, ACCE_NOMBRE) VALUES ('CRD', 'Coordinador')");
        $this->addSql("INSERT INTO ACCESO_MODULO (ACCE_ID, MODU_ID, PERM_ID) SELECT 'CRD', MODU_ID, PERM_ID FROM ACCESO_MODULO WHERE ACCE_ID = 'COO'");
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP SEQUENCE SEQ_REGISTRO_ELIMINACION');
        $this->addSql('DROP TABLE REGISTRO_ELIMINACION');
        $this->addSql('ALTER TABLE ANEXO DROP (ANEX_ELIMINADO, ANEX_FECHAELIMINACION, ANEX_ELIMINADOPOR)');
    }
}
