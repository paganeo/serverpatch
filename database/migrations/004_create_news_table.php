<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo, string $driver): void {
        if ($driver === 'mysql') {
            $pdo->exec('
                CREATE TABLE IF NOT EXISTS news_items (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    news_uid CHAR(64) NOT NULL UNIQUE,
                    source_name VARCHAR(128) NOT NULL,
                    source_host VARCHAR(128) NOT NULL,
                    title VARCHAR(512) NOT NULL,
                    summary TEXT NULL,
                    canonical_url VARCHAR(512) NOT NULL,
                    published_at DATETIME NOT NULL,
                    synced_at DATETIME NOT NULL,
                    INDEX idx_news_published (published_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ');
        } else {
            $pdo->exec('
                CREATE TABLE IF NOT EXISTS news_items (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    news_uid TEXT NOT NULL UNIQUE,
                    source_name TEXT NOT NULL,
                    source_host TEXT NOT NULL,
                    title TEXT NOT NULL,
                    summary TEXT NULL,
                    canonical_url TEXT NOT NULL,
                    published_at TEXT NOT NULL,
                    synced_at TEXT NOT NULL
                )
            ');
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_news_published ON news_items(published_at)');
        }
    },
    'down' => static function (PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS news_items');
    },
];
