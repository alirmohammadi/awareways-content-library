<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250801100636 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE categories (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(255) NOT NULL, description CLOB DEFAULT NULL)');
        $this->addSql('CREATE TABLE client_quizzes (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, client_id INTEGER NOT NULL, quiz_id INTEGER NOT NULL, version VARCHAR(20) NOT NULL, original_quiz_version VARCHAR(20) NOT NULL, assigned_at DATETIME NOT NULL --(DC2Type:datetime_immutable)
        , deadline DATETIME DEFAULT NULL --(DC2Type:datetime_immutable)
        , started_at DATETIME DEFAULT NULL --(DC2Type:datetime_immutable)
        , completed_at DATETIME DEFAULT NULL --(DC2Type:datetime_immutable)
        , status VARCHAR(20) NOT NULL, score INTEGER DEFAULT NULL, answers CLOB DEFAULT NULL --(DC2Type:json)
        , notes CLOB DEFAULT NULL, CONSTRAINT FK_C6E1DBC819EB6921 FOREIGN KEY (client_id) REFERENCES clients (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_C6E1DBC8853CD175 FOREIGN KEY (quiz_id) REFERENCES quizzes (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_C6E1DBC819EB6921 ON client_quizzes (client_id)');
        $this->addSql('CREATE INDEX IDX_C6E1DBC8853CD175 ON client_quizzes (quiz_id)');
        $this->addSql('CREATE TABLE clients (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(255) NOT NULL, email VARCHAR(180) NOT NULL, company VARCHAR(255) DEFAULT NULL, phone VARCHAR(50) DEFAULT NULL, notes CLOB DEFAULT NULL, created_at DATETIME NOT NULL --(DC2Type:datetime_immutable)
        )');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_C82E74E7927C74 ON clients (email)');
        $this->addSql('CREATE TABLE questions (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, category_id INTEGER DEFAULT NULL, text CLOB NOT NULL, type VARCHAR(50) NOT NULL, options CLOB NOT NULL --(DC2Type:json)
        , correct_answer CLOB NOT NULL --(DC2Type:json)
        , explanation CLOB DEFAULT NULL, difficulty INTEGER NOT NULL, position INTEGER DEFAULT NULL, created_at DATETIME NOT NULL --(DC2Type:datetime_immutable)
        , updated_at DATETIME DEFAULT NULL --(DC2Type:datetime_immutable)
        , CONSTRAINT FK_8ADC54D512469DE2 FOREIGN KEY (category_id) REFERENCES categories (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_8ADC54D512469DE2 ON questions (category_id)');
        $this->addSql('CREATE TABLE question_tags (question_id INTEGER NOT NULL, tag_id INTEGER NOT NULL, PRIMARY KEY(question_id, tag_id), CONSTRAINT FK_315279C91E27F6BF FOREIGN KEY (question_id) REFERENCES questions (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_315279C9BAD26311 FOREIGN KEY (tag_id) REFERENCES tags (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_315279C91E27F6BF ON question_tags (question_id)');
        $this->addSql('CREATE INDEX IDX_315279C9BAD26311 ON question_tags (tag_id)');
        $this->addSql('CREATE TABLE quizzes (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, parent_version_id INTEGER DEFAULT NULL, title VARCHAR(255) NOT NULL, description CLOB DEFAULT NULL, version VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL --(DC2Type:datetime_immutable)
        , updated_at DATETIME DEFAULT NULL --(DC2Type:datetime_immutable)
        , is_published BOOLEAN NOT NULL, time_limit INTEGER DEFAULT NULL, passing_score INTEGER DEFAULT NULL, change_log CLOB DEFAULT NULL, CONSTRAINT FK_94DC9FB5CFFA355 FOREIGN KEY (parent_version_id) REFERENCES quizzes (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_94DC9FB5CFFA355 ON quizzes (parent_version_id)');
        $this->addSql('CREATE TABLE quiz_questions (quiz_id INTEGER NOT NULL, question_id INTEGER NOT NULL, PRIMARY KEY(quiz_id, question_id), CONSTRAINT FK_8CBC2533853CD175 FOREIGN KEY (quiz_id) REFERENCES quizzes (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_8CBC25331E27F6BF FOREIGN KEY (question_id) REFERENCES questions (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_8CBC2533853CD175 ON quiz_questions (quiz_id)');
        $this->addSql('CREATE INDEX IDX_8CBC25331E27F6BF ON quiz_questions (question_id)');
        $this->addSql('CREATE TABLE tags (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(50) NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_6FBC94265E237E06 ON tags (name)');
        $this->addSql('CREATE TABLE messenger_messages (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, body CLOB NOT NULL, headers CLOB NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL --(DC2Type:datetime_immutable)
        , available_at DATETIME NOT NULL --(DC2Type:datetime_immutable)
        , delivered_at DATETIME DEFAULT NULL --(DC2Type:datetime_immutable)
        )');
        $this->addSql('CREATE INDEX IDX_75EA56E0FB7336F0 ON messenger_messages (queue_name)');
        $this->addSql('CREATE INDEX IDX_75EA56E0E3BD61CE ON messenger_messages (available_at)');
        $this->addSql('CREATE INDEX IDX_75EA56E016BA31DB ON messenger_messages (delivered_at)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE categories');
        $this->addSql('DROP TABLE client_quizzes');
        $this->addSql('DROP TABLE clients');
        $this->addSql('DROP TABLE questions');
        $this->addSql('DROP TABLE question_tags');
        $this->addSql('DROP TABLE quizzes');
        $this->addSql('DROP TABLE quiz_questions');
        $this->addSql('DROP TABLE tags');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
