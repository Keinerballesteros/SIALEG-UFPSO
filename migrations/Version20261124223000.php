<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261124223000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Módulo Calendario para los estudiantes';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('UPDATE TVM_MODULO SET MODU_ORDEN = MODU_ORDEN + 1 WHERE MODU_ORDEN >= 7');
        $this->addSql("INSERT INTO TVM_MODULO (MODU_ID, MODU_DESCRIPCION, MODU_URL, MODU_ICONCARACTER, MODU_ORDEN) VALUES ('CALENDARIO', 'Calendario', '/calendario', 'calendar', 7)");
        $this->addSql("INSERT INTO ACCESO_MODULO (ACCE_ID, MODU_ID, PERM_ID) VALUES ('PRA', 'CALENDARIO', '4')");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("DELETE FROM ACCESO_MODULO WHERE MODU_ID = 'CALENDARIO'");
        $this->addSql("DELETE FROM TVM_MODULO WHERE MODU_ID = 'CALENDARIO'");
        $this->addSql('UPDATE TVM_MODULO SET MODU_ORDEN = MODU_ORDEN - 1 WHERE MODU_ORDEN > 7');
    }
}
