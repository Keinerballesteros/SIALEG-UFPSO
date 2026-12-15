<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261214150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'La dirección consulta (solo ver) las observaciones, actas y alertas de los practicantes en convenio';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("INSERT INTO ACCESO_MODULO (ACCE_ID, MODU_ID, PERM_ID) VALUES ('COO', 'CONVENIO', '4')");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("DELETE FROM ACCESO_MODULO WHERE ACCE_ID = 'COO' AND MODU_ID = 'CONVENIO'");
    }
}
