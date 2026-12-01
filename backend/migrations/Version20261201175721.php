<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261201175721 extends AbstractMigration
{
    public function getDescription(): string
{
    return 'Insère les rôles de référence';
}

public function up(Schema $schema): void
{
    $this->addSql("INSERT INTO role (code, libelle) VALUES
        ('ROLE_ABONNE', 'Abonné'),
        ('ROLE_AUTEUR', 'Auteur'),
        ('ROLE_DESIGNER', 'Designer'),
        ('ROLE_FOURNISSEUR', 'Fournisseur de données'),
        ('ROLE_ADMIN', 'Administrateur')");
}

public function down(Schema $schema): void
{
    $this->addSql("DELETE FROM role WHERE code IN ('ROLE_ABONNE', 'ROLE_AUTEUR', 'ROLE_DESIGNER', 'ROLE_FOURNISSEUR', 'ROLE_ADMIN')");
}
}
