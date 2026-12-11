<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo, string $driver): void {
        if ($driver === 'mysql') {
            $pdo->exec('
                CREATE TABLE IF NOT EXISTS advisories (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    advisory_uid VARCHAR(128) NOT NULL UNIQUE,
                    source_key VARCHAR(64) NOT NULL,
                    vendor_advisory_id VARCHAR(128) NOT NULL,
                    product_id INT UNSIGNED NULL,
                    release_id INT UNSIGNED NULL,
                    title VARCHAR(512) NOT NULL,
                    summary TEXT NOT NULL,
                    vendor_severity VARCHAR(32) NOT NULL DEFAULT "unknown",
                    patch_status VARCHAR(32) NOT NULL DEFAULT "published" COMMENT "published|unpatched|superseded|withdrawn|disputed",
                    mitigation_notes TEXT NULL,
                    kb_article VARCHAR(64) NULL,
                    published_at DATETIME NULL,
                    updated_at DATETIME NULL,
                    withdrawn_at DATETIME NULL,
                    synced_at DATETIME NOT NULL,
                    canonical_url VARCHAR(512) NOT NULL,
                    upstream_checksum VARCHAR(128) NULL,
                    license_terms VARCHAR(255) NULL,
                    fetch_method VARCHAR(64) NOT NULL,
                    raw_snapshot_id INT UNSIGNED NULL,
                    content_hash CHAR(64) NOT NULL,
                    discrepancy_note TEXT NULL,
                    created_at DATETIME NOT NULL,
                    CONSTRAINT fk_adv_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
                    CONSTRAINT fk_adv_release FOREIGN KEY (release_id) REFERENCES releases(id) ON DELETE SET NULL,
                    INDEX idx_adv_source (source_key),
                    INDEX idx_adv_severity (vendor_severity),
                    INDEX idx_adv_patch_status (patch_status),
                    INDEX idx_adv_published (published_at),
                    INDEX idx_adv_kb (kb_article)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ');

            $pdo->exec('
                CREATE TABLE IF NOT EXISTS cves (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    cve_id VARCHAR(32) NOT NULL UNIQUE,
                    cvss_v3_score DECIMAL(3,1) NULL,
                    cvss_v3_vector VARCHAR(128) NULL,
                    nvd_severity VARCHAR(32) NULL,
                    nvd_description TEXT NULL,
                    nvd_url VARCHAR(255) NULL,
                    is_kev TINYINT(1) NOT NULL DEFAULT 0,
                    kev_date_added DATE NULL,
                    kev_due_date DATE NULL,
                    kev_ransomware_use VARCHAR(64) NULL,
                    kev_notes TEXT NULL,
                    country_code CHAR(2) NULL,
                    enriched_at DATETIME NULL,
                    created_at DATETIME NOT NULL,
                    INDEX idx_cves_kev (is_kev),
                    INDEX idx_cves_severity (nvd_severity)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ');

            $pdo->exec('
                CREATE TABLE IF NOT EXISTS advisory_cves (
                    advisory_id INT UNSIGNED NOT NULL,
                    cve_id INT UNSIGNED NOT NULL,
                    vendor_severity_claim VARCHAR(32) NULL,
                    nvd_severity_claim VARCHAR(32) NULL,
                    has_discrepancy TINYINT(1) NOT NULL DEFAULT 0,
                    discrepancy_detail TEXT NULL,
                    PRIMARY KEY (advisory_id, cve_id),
                    CONSTRAINT fk_ac_adv FOREIGN KEY (advisory_id) REFERENCES advisories(id) ON DELETE CASCADE,
                    CONSTRAINT fk_ac_cve FOREIGN KEY (cve_id) REFERENCES cves(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ');

            $pdo->exec('
                CREATE TABLE IF NOT EXISTS fixed_packages (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    advisory_id INT UNSIGNED NOT NULL,
                    release_id INT UNSIGNED NULL,
                    package_name VARCHAR(191) NOT NULL,
                    architecture VARCHAR(64) NOT NULL DEFAULT "all",
                    affected_version VARCHAR(128) NULL,
                    fixed_version VARCHAR(128) NULL,
                    availability_status VARCHAR(32) NOT NULL DEFAULT "fixed" COMMENT "fixed|not_fixed|will_not_fix|unknown|eol",
                    update_command TEXT NULL,
                    reboot_required TINYINT(1) NOT NULL DEFAULT 0,
                    source_url VARCHAR(512) NULL,
                    CONSTRAINT fk_fp_adv FOREIGN KEY (advisory_id) REFERENCES advisories(id) ON DELETE CASCADE,
                    CONSTRAINT fk_fp_rel FOREIGN KEY (release_id) REFERENCES releases(id) ON DELETE SET NULL,
                    INDEX idx_fp_pkg (package_name),
                    INDEX idx_fp_status (availability_status)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ');
        } else {
            $pdo->exec('
                CREATE TABLE IF NOT EXISTS advisories (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    advisory_uid TEXT NOT NULL UNIQUE,
                    source_key TEXT NOT NULL,
                    vendor_advisory_id TEXT NOT NULL,
                    product_id INTEGER NULL,
                    release_id INTEGER NULL,
                    title TEXT NOT NULL,
                    summary TEXT NOT NULL,
                    vendor_severity TEXT NOT NULL DEFAULT "unknown",
                    patch_status TEXT NOT NULL DEFAULT "published",
                    mitigation_notes TEXT NULL,
                    kb_article TEXT NULL,
                    published_at TEXT NULL,
                    updated_at TEXT NULL,
                    withdrawn_at TEXT NULL,
                    synced_at TEXT NOT NULL,
                    canonical_url TEXT NOT NULL,
                    upstream_checksum TEXT NULL,
                    license_terms TEXT NULL,
                    fetch_method TEXT NOT NULL,
                    raw_snapshot_id INTEGER NULL,
                    content_hash TEXT NOT NULL,
                    discrepancy_note TEXT NULL,
                    created_at TEXT NOT NULL,
                    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
                    FOREIGN KEY (release_id) REFERENCES releases(id) ON DELETE SET NULL
                )
            ');
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_adv_source ON advisories(source_key)');
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_adv_severity ON advisories(vendor_severity)');
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_adv_patch_status ON advisories(patch_status)');
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_adv_published ON advisories(published_at)');

            $pdo->exec('
                CREATE TABLE IF NOT EXISTS cves (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    cve_id TEXT NOT NULL UNIQUE,
                    cvss_v3_score REAL NULL,
                    cvss_v3_vector TEXT NULL,
                    nvd_severity TEXT NULL,
                    nvd_description TEXT NULL,
                    nvd_url TEXT NULL,
                    is_kev INTEGER NOT NULL DEFAULT 0,
                    kev_date_added TEXT NULL,
                    kev_due_date TEXT NULL,
                    kev_ransomware_use TEXT NULL,
                    kev_notes TEXT NULL,
                    country_code TEXT NULL,
                    enriched_at TEXT NULL,
                    created_at TEXT NOT NULL
                )
            ');
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_cves_kev ON cves(is_kev)');

            $pdo->exec('
                CREATE TABLE IF NOT EXISTS advisory_cves (
                    advisory_id INTEGER NOT NULL,
                    cve_id INTEGER NOT NULL,
                    vendor_severity_claim TEXT NULL,
                    nvd_severity_claim TEXT NULL,
                    has_discrepancy INTEGER NOT NULL DEFAULT 0,
                    discrepancy_detail TEXT NULL,
                    PRIMARY KEY (advisory_id, cve_id),
                    FOREIGN KEY (advisory_id) REFERENCES advisories(id) ON DELETE CASCADE,
                    FOREIGN KEY (cve_id) REFERENCES cves(id) ON DELETE CASCADE
                )
            ');

            $pdo->exec('
                CREATE TABLE IF NOT EXISTS fixed_packages (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    advisory_id INTEGER NOT NULL,
                    release_id INTEGER NULL,
                    package_name TEXT NOT NULL,
                    architecture TEXT NOT NULL DEFAULT "all",
                    affected_version TEXT NULL,
                    fixed_version TEXT NULL,
                    availability_status TEXT NOT NULL DEFAULT "fixed",
                    update_command TEXT NULL,
                    reboot_required INTEGER NOT NULL DEFAULT 0,
                    source_url TEXT NULL,
                    FOREIGN KEY (advisory_id) REFERENCES advisories(id) ON DELETE CASCADE,
                    FOREIGN KEY (release_id) REFERENCES releases(id) ON DELETE SET NULL
                )
            ');
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_fp_pkg ON fixed_packages(package_name)');
        }
    },
    'down' => static function (PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS fixed_packages');
        $pdo->exec('DROP TABLE IF EXISTS advisory_cves');
        $pdo->exec('DROP TABLE IF EXISTS cves');
        $pdo->exec('DROP TABLE IF EXISTS advisories');
    },
];
