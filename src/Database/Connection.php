<?php

declare(strict_types=1);

namespace App\Database;

use App\Support\Env;
use PDO;
use PDOException;
use RuntimeException;

final class Connection
{
    private static ?PDO $instance = null;

    public static function get(bool $migrator = false): PDO
    {
        if (self::$instance !== null) {
            return self::$instance;
        }

        $driver = strtolower(Env::get('DB_DRIVER', 'sqlite') ?? 'sqlite');

        if ($driver === 'sqlite') {
            $path = Env::get('DB_SQLITE_PATH', 'storage/database/serverpatch.sqlite') ?? 'storage/database/serverpatch.sqlite';
            if ($path !== ':memory:' && !str_starts_with($path, '/') && !preg_match('/^[A-Za-z]:[\\\\\\/]/', $path)) {
                $path = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
            }
            if ($path !== ':memory:') {
                $dir = dirname($path);
                if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
                    throw new RuntimeException("Unable to create SQLite directory: {$dir}");
                }
            }
            $pdo = new PDO("sqlite:{$path}", null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $pdo->exec('PRAGMA foreign_keys = ON;');
            $pdo->exec('PRAGMA journal_mode = WAL;');
            self::$instance = $pdo;
            return $pdo;
        }

        if ($driver === 'mysql') {
            $host = Env::get('DB_HOST', '127.0.0.1') ?? '127.0.0.1';
            $port = Env::get('DB_PORT', '3306') ?? '3306';
            $db = Env::get('DB_DATABASE', 'serverpatch_atlas') ?? 'serverpatch_atlas';
            $user = $migrator
                ? (Env::get('DB_MIGRATION_USERNAME') ?: Env::get('DB_USERNAME', 'serverpatch_app'))
                : Env::get('DB_USERNAME', 'serverpatch_app');
            $pass = $migrator
                ? (Env::get('DB_MIGRATION_PASSWORD') ?: Env::get('DB_PASSWORD', ''))
                : Env::get('DB_PASSWORD', '');

            $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";
            try {
                $pdo = new PDO($dsn, (string) $user, (string) $pass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
                $pdo->exec("SET time_zone = '+00:00'");
                self::$instance = $pdo;
                return $pdo;
            } catch (PDOException $e) {
                throw new RuntimeException('Database connection failed: ' . $e->getCode(), 0, $e);
            }
        }

        throw new RuntimeException("Unsupported DB_DRIVER: {$driver}");
    }

    public static function setInstance(?PDO $pdo): void
    {
        self::$instance = $pdo;
    }

    public static function driver(PDO $pdo): string
    {
        return (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    }
}
