# AGENTS Instructions — Symfony + Doctrine + OpenAI API (Optimized)

## 📌 General development rules
- Follow **PSR-12** for PHP.
- Honor `.editorconfig` for indentation and line endings.
- Keep commits **clear and focused**:
  - `feat:` new feature
  - `fix:` bug fix
  - `chore:` maintenance
- Strict code: add `declare(strict_types=1);` at the top of every PHP file.
- Variable and method names in English.
- Document all public methods with **PHPDoc**.

---

## 🚀 Installation / Setup
1. **Backend**
   ```bash
   composer install
   ```
   If environment error: copy `.env.dev` → `.env` then set:
   ```
   DATABASE_URL=sqlite:///%kernel.project_dir%/var/test.db
   ```
2. **Frontend**
   ```bash
 npm install
  ```
  Rebuild after any change in `/assets`:
  ```bash
  npm run build
  ```
  If `@hotwired/stimulus` or other importmap packages are missing, install them:
  ```bash
  php bin/console importmap:install
  ```

---

## 🧪 Tests & Quality
- **Tests**: `./vendor/bin/phpunit` → 0 failures before commit.
- **Lint**:
  - YAML: `php bin/console lint:yaml config`
  - Twig: `php bin/console lint:twig templates`
  - Translations: `php bin/console lint:xliff translations`
  If phpunit reports missing importmap packages, run:
  ```bash
  php bin/console importmap:install
  ```

---

## 🗄 Doctrine Migration Generator (Strict rules)
**Mission:** Generate robust Doctrine migrations compatible with MySQL, avoiding “table already exists” or “index not found” errors.

### Guidelines
1. **Syntax & Namespace**
   - `declare(strict_types=1);`
   - `namespace DoctrineMigrations;`
   - Extend `Doctrine\\Migrations\\AbstractMigration`

2. **Table creation**
   ```sql
   CREATE TABLE IF NOT EXISTS `table_name` (
       `id` INT AUTO_INCREMENT NOT NULL,
       PRIMARY KEY(`id`)
   ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
   ```
   - Include charset and collation.
   - Use **IF NOT EXISTS** to avoid errors.

3. **Table drop**
   ```sql
   DROP TABLE IF EXISTS `table_name`
   ```

4. **Add / Drop columns**
   - Add:
     ```sql
     ALTER TABLE `table_name` ADD COLUMN IF NOT EXISTS `col_name` TYPE DEFAULT NULL
     ```
   - Drop:
     ```sql
     ALTER TABLE `table_name` DROP COLUMN IF EXISTS `col_name`
     ```

5. **Add / Drop indexes**
   - Add:
     ```sql
     CREATE INDEX IF NOT EXISTS idx_name ON `table_name`(`col`)
     ```
   - Drop:
     ```sql
     DROP INDEX IF EXISTS idx_name ON `table_name`
     ```

6. **Foreign keys and constraints**
   - Add:
     ```sql
     ALTER TABLE `child_table`
     ADD CONSTRAINT fk_child_parent
     FOREIGN KEY (`parent_id`) REFERENCES `parent_table`(`id`)
     ON DELETE CASCADE ON UPDATE CASCADE
     ```
     **Only** if the key does not already exist (`information_schema` may be consulted).
   - Drop:
     ```sql
     ALTER TABLE `child_table` DROP FOREIGN KEY IF EXISTS fk_child_parent
     ```

7. **Initial data**
   - When a table is created, insert default data if needed:
     ```sql
     INSERT INTO `settings` (`key`, `value`) VALUES ('site_name', 'My Website')
     ```
     **Only** if the data does not already exist.

8. **Compatibility**
   - MySQL only.
   - Always wrap table and column names with backticks ` `.

9. **up() / down() methods**
   - Every `up()` statement must have its inverse in `down()`.
   - Provide a clear `getDescription()`.

---

### 📄 Recommended skeleton
```php
<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\\DBAL\\Schema\\Schema;
use Doctrine\\Migrations\\AbstractMigration;

final class VersionYYYYMMDDHHMMSS extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Short description of the migration';
    }

    public function up(Schema $schema): void
    {
        // Table creation
        $this->addSql('CREATE TABLE IF NOT EXISTS `my_table` (
            `id` INT AUTO_INCREMENT NOT NULL,
            `name` VARCHAR(255) DEFAULT NULL,
            PRIMARY KEY(`id`)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // Index creation
        $this->addSql('CREATE INDEX IF NOT EXISTS idx_name ON `my_table`(`name`)');

        // Foreign key
        $this->addSql('ALTER TABLE `my_table` ADD CONSTRAINT fk_my_table_other
            FOREIGN KEY (`other_id`) REFERENCES `other_table`(`id`)
            ON DELETE CASCADE ON UPDATE CASCADE');

        // Default data
        $this->addSql('INSERT INTO `my_table` (`name`) SELECT ''Default'' FROM DUAL
            WHERE NOT EXISTS (SELECT 1 FROM `my_table` WHERE `name` = ''Default'')');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE `my_table` DROP FOREIGN KEY IF EXISTS fk_my_table_other');
        $this->addSql('DROP INDEX IF EXISTS idx_name ON `my_table`');
        $this->addSql('DROP TABLE IF EXISTS `my_table`');
    }
}
```

---

## 🤖 OpenAI API Integration (Tags & Translations)
- Encode the image in **Base64**.
- Send to the model through `/v1/responses`:
  ```json
  {
    "model": "gpt-5",
    "input": [
      {
        "role": "user",
        "content": [
          { "type": "input_text", "text": "Provide a comma-separated list of tags for this image" },
          { "type": "input_image", "image_base64": "<base64>" }
        ]
      }
    ]
  }
  ```
- Parse the JSON, insert the tags into the database, then trigger an **automatic translation** for each supported language.
- If a translation already exists, do not recreate it.

---

## 🔄 Good practices for Codex commits
- Test migrations locally BEFORE committing.
- A migration commit: single, descriptive commit.
- Rollback:
  ```bash
  php bin/console doctrine:migrations:migrate prev
  ```
  then regenerate.
