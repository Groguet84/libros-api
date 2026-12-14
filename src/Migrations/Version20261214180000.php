<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261214180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the user, book and review tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE book (id INT AUTO_INCREMENT NOT NULL, work_key VARCHAR(20) NOT NULL, isbn13 VARCHAR(13) DEFAULT NULL, title VARCHAR(255) NOT NULL, author VARCHAR(255) DEFAULT NULL, cover_url VARCHAR(255) DEFAULT NULL, publisher VARCHAR(255) DEFAULT NULL, published_year SMALLINT DEFAULT NULL, page_count INT DEFAULT NULL, synopsis LONGTEXT DEFAULT NULL, average_rating DOUBLE PRECISION DEFAULT NULL, ratings_count INT NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_CBE5A331F0FEFC35 (work_key), UNIQUE INDEX UNIQ_CBE5A3318AA0DA28 (isbn13), INDEX idx_book_average_rating (average_rating), INDEX idx_book_created_at (created_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_uca1400_ai_ci`');
        $this->addSql('CREATE TABLE review (id INT AUTO_INCREMENT NOT NULL, rating SMALLINT NOT NULL, body LONGTEXT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, user_id INT NOT NULL, book_id INT NOT NULL, INDEX idx_review_book_created_at (book_id, created_at), UNIQUE INDEX uniq_review_user_book (user_id, book_id), INDEX IDX_794381C6A76ED395 (user_id), INDEX IDX_794381C616A2B381 (book_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_uca1400_ai_ci`');
        $this->addSql('CREATE TABLE `user` (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, password VARCHAR(255) NOT NULL, display_name VARCHAR(50) NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_8D93D649E7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_uca1400_ai_ci`');
        $this->addSql('ALTER TABLE review ADD CONSTRAINT FK_794381C6A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE review ADD CONSTRAINT FK_794381C616A2B381 FOREIGN KEY (book_id) REFERENCES book (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE review DROP FOREIGN KEY FK_794381C6A76ED395');
        $this->addSql('ALTER TABLE review DROP FOREIGN KEY FK_794381C616A2B381');
        $this->addSql('DROP TABLE review');
        $this->addSql('DROP TABLE book');
        $this->addSql('DROP TABLE `user`');
    }
}
