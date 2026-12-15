<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261125120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Cada estudiante tiene un solo turno por semana';
    }

    // Oracle confirma cada DDL por su cuenta
    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        // Quien tenía varios turnos conserva el primero de la semana (puede cambiarlo en su perfil)
        $this->addSql("DELETE FROM HORARIO_PRACTICANTE WHERE ROWID NOT IN (
            SELECT R FROM (SELECT ROWID AS R, ROW_NUMBER() OVER (PARTITION BY PRAC_ID ORDER BY HOPR_DIA, DECODE(HOPR_JORNADA, 'M', 1, 'T', 2, 3)) AS N FROM HORARIO_PRACTICANTE) WHERE N = 1)");
        $this->addSql('DROP INDEX IDX_1B7B644124270157');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_TURNO_POR_PRACTICANTE ON HORARIO_PRACTICANTE (PRAC_ID)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX UNIQ_TURNO_POR_PRACTICANTE');
        $this->addSql('CREATE INDEX IDX_1B7B644124270157 ON HORARIO_PRACTICANTE (PRAC_ID)');
    }
}
