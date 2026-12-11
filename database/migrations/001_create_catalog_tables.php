<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo, string $driver): void {
        if ($driver === 'mysql') {
            $pdo->exec('
                CREATE TABLE IF NOT EXISTS vendors (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    slug VARCHAR(64) NOT NULL UNIQUE,
                    name VARCHAR(128) NOT NULL,
                    country_code CHAR(2) NULL,
                    region VARCHAR(64) NULL,
                    website_url VARCHAR(255) NOT NULL,
                    security_url VARCHAR(255) NULL,
                    created_at DATETIME NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ');

            $pdo->exec('
                CREATE TABLE IF NOT EXISTS products (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    vendor_id INT UNSIGNED NOT NULL,
                    slug VARCHAR(80) NOT NULL UNIQUE,
                    official_name VARCHAR(128) NOT NULL,
                    family VARCHAR(32) NOT NULL COMMENT "linux|unix|unix_like|windows|virtualization",
                    is_certified_unix TINYINT(1) NOT NULL DEFAULT 0,
                    lifecycle_url VARCHAR(255) NULL,
                    primary_source_url VARCHAR(255) NULL,
                    package_manager VARCHAR(64) NULL,
                    update_command_template TEXT NULL,
                    notes TEXT NULL,
                    created_at DATETIME NOT NULL,
                    CONSTRAINT fk_products_vendor FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE CASCADE,
                    INDEX idx_products_family (family)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ');

            $pdo->exec('
                CREATE TABLE IF NOT EXISTS releases (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    product_id INT UNSIGNED NOT NULL,
                    slug VARCHAR(100) NOT NULL UNIQUE,
                    version VARCHAR(64) NOT NULL,
                    codename VARCHAR(64) NULL,
                    edition VARCHAR(64) NULL,
                    architectures VARCHAR(191) NULL,
                    release_date DATE NULL,
                    standard_eol_date DATE NULL,
                    extended_eol_date DATE NULL,
                    support_status VARCHAR(32) NOT NULL DEFAULT "unknown" COMMENT "supported|limited_maintenance|eol|unknown",
                    lifecycle_url VARCHAR(255) NULL,
                    source_url VARCHAR(255) NULL,
                    data_provenance VARCHAR(255) NOT NULL,
                    last_verified_at DATETIME NULL,
                    created_at DATETIME NOT NULL,
                    CONSTRAINT fk_releases_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
                    UNIQUE KEY uq_product_version_edition (product_id, version, edition),
                    INDEX idx_releases_status (support_status)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ');
        } else {
            $pdo->exec('
                CREATE TABLE IF NOT EXISTS vendors (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    slug TEXT NOT NULL UNIQUE,
                    name TEXT NOT NULL,
                    country_code TEXT NULL,
                    region TEXT NULL,
                    website_url TEXT NOT NULL,
                    security_url TEXT NULL,
                    created_at TEXT NOT NULL
                )
            ');

            $pdo->exec('
                CREATE TABLE IF NOT EXISTS products (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    vendor_id INTEGER NOT NULL,
                    slug TEXT NOT NULL UNIQUE,
                    official_name TEXT NOT NULL,
                    family TEXT NOT NULL,
                    is_certified_unix INTEGER NOT NULL DEFAULT 0,
                    lifecycle_url TEXT NULL,
                    primary_source_url TEXT NULL,
                    package_manager TEXT NULL,
                    update_command_template TEXT NULL,
                    notes TEXT NULL,
                    created_at TEXT NOT NULL,
                    FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE CASCADE
                )
            ');

            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_products_family ON products(family)');

            $pdo->exec('
                CREATE TABLE IF NOT EXISTS releases (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    product_id INTEGER NOT NULL,
                    slug TEXT NOT NULL UNIQUE,
                    version TEXT NOT NULL,
                    codename TEXT NULL,
                    edition TEXT NULL,
                    architectures TEXT NULL,
                    release_date TEXT NULL,
                    standard_eol_date TEXT NULL,
                    extended_eol_date TEXT NULL,
                    support_status TEXT NOT NULL DEFAULT "unknown",
                    lifecycle_url TEXT NULL,
                    source_url TEXT NULL,
                    data_provenance TEXT NOT NULL,
                    last_verified_at TEXT NULL,
                    created_at TEXT NOT NULL,
                    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
                    UNIQUE (product_id, version, edition)
                )
            ');

            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_releases_status ON releases(support_status)');
        }
    },
    'down' => static function (PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS releases');
        $pdo->exec('DROP TABLE IF EXISTS products');
        $pdo->exec('DROP TABLE IF EXISTS vendors');
    },
];
