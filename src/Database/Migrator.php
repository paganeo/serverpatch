<?php

declare(strict_types=1);

namespace App\Database;

use PDO;
use RuntimeException;

final class Migrator
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $migrationsDir
    ) {
    }

    public function migrate(): array
    {
        $this->ensureMigrationsTable();
        $applied = $this->getAppliedMigrations();
        $files = glob($this->migrationsDir . DIRECTORY_SEPARATOR . '*.php') ?: [];
        sort($files);

        $newlyApplied = [];
        foreach ($files as $file) {
            $name = basename($file, '.php');
            if (in_array($name, $applied, true)) {
                continue;
            }
            $migration = require $file;
            if (!is_array($migration) || !isset($migration['up']) || !is_callable($migration['up'])) {
                throw new RuntimeException("Invalid migration file: {$file}");
            }
            $migration['up']($this->pdo, Connection::driver($this->pdo));
            $stmt = $this->pdo->prepare('INSERT INTO migrations (migration, applied_at) VALUES (:migration, :applied_at)');
            $stmt->execute([
                ':migration' => $name,
                ':applied_at' => gmdate('Y-m-d H:i:s'),
            ]);
            $newlyApplied[] = $name;
        }

        return $newlyApplied;
    }

    public function rollbackLast(): ?string
    {
        $this->ensureMigrationsTable();
        $stmt = $this->pdo->query('SELECT migration FROM migrations ORDER BY id DESC LIMIT 1');
        $row = $stmt ? $stmt->fetch() : false;
        if (!$row) {
            return null;
        }
        $name = (string) $row['migration'];
        $file = $this->migrationsDir . DIRECTORY_SEPARATOR . $name . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("Migration file missing for rollback: {$file}");
        }
        $migration = require $file;
        if (isset($migration['down']) && is_callable($migration['down'])) {
            $migration['down']($this->pdo, Connection::driver($this->pdo));
        }
        $del = $this->pdo->prepare('DELETE FROM migrations WHERE migration = :migration');
        $del->execute([':migration' => $name]);
        return $name;
    }

    private function ensureMigrationsTable(): void
    {
        $driver = Connection::driver($this->pdo);
        if ($driver === 'mysql') {
            $this->pdo->exec(
                'CREATE TABLE IF NOT EXISTS migrations (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    migration VARCHAR(191) NOT NULL UNIQUE,
                    applied_at DATETIME NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
        } else {
            $this->pdo->exec(
                'CREATE TABLE IF NOT EXISTS migrations (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    migration TEXT NOT NULL UNIQUE,
                    applied_at TEXT NOT NULL
                )'
            );
        }
    }

    private function getAppliedMigrations(): array
    {
        $stmt = $this->pdo->query('SELECT migration FROM migrations ORDER BY id ASC');
        return $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
    }
}
