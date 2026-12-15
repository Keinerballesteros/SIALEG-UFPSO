<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261214120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Calendario para dirección, coordinación y asesores; nombres profesionales de los roles';
    }

    public function up(Schema $schema): void
    {
        foreach (['COO', 'CRD', 'ASE'] as $acceso) {
            $this->addSql("INSERT INTO ACCESO_MODULO (ACCE_ID, MODU_ID, PERM_ID) VALUES ('$acceso', 'CALENDARIO', '4')");
        }
        $this->addSql("UPDATE TVM_ACCESO SET ACCE_NOMBRE = 'Abogado(a) practicante' WHERE ACCE_ID = 'PRA'");
        $this->addSql("UPDATE TVM_ACCESO SET ACCE_NOMBRE = 'Abogado(a) asesor(a)' WHERE ACCE_ID = 'ASE'");
        $this->addSql("UPDATE TVM_MODULO SET MODU_DESCRIPCION = 'Abogados practicantes' WHERE MODU_ID = 'ESTUDIANTES'");
        $this->addSql("UPDATE TVM_MODULO SET MODU_DESCRIPCION = 'Abogados asesores' WHERE MODU_ID = 'PROFESORES'");
        $this->addSql("UPDATE TVM_MODULO SET MODU_DESCRIPCION = 'Practicantes en convenio' WHERE MODU_ID = 'CONVENIO'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("DELETE FROM ACCESO_MODULO WHERE MODU_ID = 'CALENDARIO' AND ACCE_ID IN ('COO', 'CRD', 'ASE')");
        $this->addSql("UPDATE TVM_ACCESO SET ACCE_NOMBRE = 'Estudiante' WHERE ACCE_ID = 'PRA'");
        $this->addSql("UPDATE TVM_ACCESO SET ACCE_NOMBRE = 'Asesor (Profesor)' WHERE ACCE_ID = 'ASE'");
        $this->addSql("UPDATE TVM_MODULO SET MODU_DESCRIPCION = 'Estudiantes' WHERE MODU_ID = 'ESTUDIANTES'");
        $this->addSql("UPDATE TVM_MODULO SET MODU_DESCRIPCION = 'Profesores' WHERE MODU_ID = 'PROFESORES'");
        $this->addSql("UPDATE TVM_MODULO SET MODU_DESCRIPCION = 'Estudiantes en convenio' WHERE MODU_ID = 'CONVENIO'");
    }
}
