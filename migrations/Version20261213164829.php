<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261213164829 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE heroes DROP CONSTRAINT fk_578c8fc7a76ed395');
        $this->addSql('DROP INDEX idx_578c8fc7a76ed395');
        $this->addSql('ALTER TABLE heroes ALTER user_id SET NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE heroes ALTER user_id DROP NOT NULL');
        $this->addSql('ALTER TABLE heroes ADD CONSTRAINT fk_578c8fc7a76ed395 FOREIGN KEY (user_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE INDEX idx_578c8fc7a76ed395 ON heroes (user_id)');
    }
}
