<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260214101211 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE church (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, leader VARCHAR(255) NOT NULL, address VARCHAR(500) DEFAULT NULL, district_id INT NOT NULL, mission_id INT NOT NULL, INDEX IDX_90CDDD45B08FA272 (district_id), INDEX IDX_90CDDD45BE6CAE90 (mission_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE district (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, leader VARCHAR(255) NOT NULL, contact_information VARCHAR(255) DEFAULT NULL, mission_id INT NOT NULL, INDEX IDX_31C15487BE6CAE90 (mission_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE mission (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, leader VARCHAR(255) NOT NULL, location VARCHAR(255) DEFAULT NULL, contact_information VARCHAR(255) DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE church ADD CONSTRAINT FK_90CDDD45B08FA272 FOREIGN KEY (district_id) REFERENCES district (id)');
        $this->addSql('ALTER TABLE church ADD CONSTRAINT FK_90CDDD45BE6CAE90 FOREIGN KEY (mission_id) REFERENCES mission (id)');
        $this->addSql('ALTER TABLE district ADD CONSTRAINT FK_31C15487BE6CAE90 FOREIGN KEY (mission_id) REFERENCES mission (id)');
        $this->addSql('ALTER TABLE user ADD date_of_birth DATE DEFAULT NULL, ADD age_group VARCHAR(20) DEFAULT NULL, ADD phone_number VARCHAR(30) DEFAULT NULL, ADD membership_status VARCHAR(20) DEFAULT NULL, ADD date_of_membership DATE DEFAULT NULL, ADD church_id INT DEFAULT NULL, ADD district_id INT DEFAULT NULL, ADD mission_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE user ADD CONSTRAINT FK_8D93D649C1538FD4 FOREIGN KEY (church_id) REFERENCES church (id)');
        $this->addSql('ALTER TABLE user ADD CONSTRAINT FK_8D93D649B08FA272 FOREIGN KEY (district_id) REFERENCES district (id)');
        $this->addSql('ALTER TABLE user ADD CONSTRAINT FK_8D93D649BE6CAE90 FOREIGN KEY (mission_id) REFERENCES mission (id)');
        $this->addSql('CREATE INDEX IDX_8D93D649C1538FD4 ON user (church_id)');
        $this->addSql('CREATE INDEX IDX_8D93D649B08FA272 ON user (district_id)');
        $this->addSql('CREATE INDEX IDX_8D93D649BE6CAE90 ON user (mission_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE church DROP FOREIGN KEY FK_90CDDD45B08FA272');
        $this->addSql('ALTER TABLE church DROP FOREIGN KEY FK_90CDDD45BE6CAE90');
        $this->addSql('ALTER TABLE district DROP FOREIGN KEY FK_31C15487BE6CAE90');
        $this->addSql('DROP TABLE church');
        $this->addSql('DROP TABLE district');
        $this->addSql('DROP TABLE mission');
        $this->addSql('ALTER TABLE `user` DROP FOREIGN KEY FK_8D93D649C1538FD4');
        $this->addSql('ALTER TABLE `user` DROP FOREIGN KEY FK_8D93D649B08FA272');
        $this->addSql('ALTER TABLE `user` DROP FOREIGN KEY FK_8D93D649BE6CAE90');
        $this->addSql('DROP INDEX IDX_8D93D649C1538FD4 ON `user`');
        $this->addSql('DROP INDEX IDX_8D93D649B08FA272 ON `user`');
        $this->addSql('DROP INDEX IDX_8D93D649BE6CAE90 ON `user`');
        $this->addSql('ALTER TABLE `user` DROP date_of_birth, DROP age_group, DROP phone_number, DROP membership_status, DROP date_of_membership, DROP church_id, DROP district_id, DROP mission_id');
    }
}
