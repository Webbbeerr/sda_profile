<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260214105429 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE church ADD region VARCHAR(255) DEFAULT NULL, ADD province VARCHAR(255) DEFAULT NULL, ADD municipality VARCHAR(255) DEFAULT NULL, ADD barangay VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE mission ADD province VARCHAR(255) DEFAULT NULL, ADD municipality VARCHAR(255) DEFAULT NULL, ADD barangay VARCHAR(255) DEFAULT NULL, CHANGE location region VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE church DROP region, DROP province, DROP municipality, DROP barangay');
        $this->addSql('ALTER TABLE mission ADD location VARCHAR(255) DEFAULT NULL, DROP region, DROP province, DROP municipality, DROP barangay');
    }
}
