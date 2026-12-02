<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261202150039 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Création de la table media';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE media (id INT AUTO_INCREMENT NOT NULL, nom_original VARCHAR(255) NOT NULL, nom_fichier VARCHAR(100) NOT NULL, type_mime VARCHAR(100) NOT NULL, taille INT NOT NULL, largeur INT DEFAULT NULL, hauteur INT DEFAULT NULL, texte_alternatif VARCHAR(255) NOT NULL, titre VARCHAR(255) DEFAULT NULL, empreinte VARCHAR(64) NOT NULL, date_ajout DATETIME NOT NULL, auteur_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_MEDIA_NOM_FICHIER (nom_fichier), UNIQUE INDEX UNIQ_MEDIA_EMPREINTE (empreinte), INDEX IDX_6A2CA10C60BB6FE6 (auteur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE media ADD CONSTRAINT FK_6A2CA10C60BB6FE6 FOREIGN KEY (auteur_id) REFERENCES utilisateur (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE media DROP FOREIGN KEY FK_6A2CA10C60BB6FE6');
        $this->addSql('DROP TABLE media');
    }
}
