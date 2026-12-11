<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo, string $driver): void {
        if ($driver === 'mysql') {
            $pdo->exec('
                CREATE TABLE IF NOT EXISTS source_catalog (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    source_key VARCHAR(64) NOT NULL UNIQUE,
                    name VARCHAR(128) NOT NULL,
                    family VARCHAR(32) NOT NULL,
                    vendor_name VARCHAR(128) NOT NULL,
                    feed_url VARCHAR(512) NOT NULL,
                    allowed_host VARCHAR(191) NOT NULL,
                    fetch_method VARCHAR(64) NOT NULL,
                    automation_status VARCHAR(32) NOT NULL DEFAULT "automated" COMMENT "automated|manual_only|restricted|planned",
                    sla_minutes INT UNSIGNED NOT NULL DEFAULT 120,
                    license_terms VARCHAR(255) NOT NULL,
                    known_gaps TEXT NULL,
                    etag VARCHAR(191) NULL,
                    last_modified VARCHAR(191) NULL,
                    last_checked_at DATETIME NULL,
                    last_success_at DATETIME NULL,
                    status VARCHAR(32) NOT NULL DEFAULT "pending" COMMENT "healthy|stale|error|restricted|pending",
                    last_error TEXT NULL,
                    is_enabled TINYINT(1) NOT NULL DEFAULT 1
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ');

            $pdo->exec('
                CREATE TABLE IF NOT EXISTS source_runs (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    source_key VARCHAR(64) NOT NULL,
                    started_at DATETIME NOT NULL,
                    finished_at DATETIME NULL,
                    status VARCHAR(32) NOT NULL COMMENT "running|success|not_modified|failed|skipped",
                    http_status INT UNSIGNED NULL,
                    items_fetched INT UNSIGNED NOT NULL DEFAULT 0,
                    items_upserted INT UNSIGNED NOT NULL DEFAULT 0,
                    events_emitted INT UNSIGNED NOT NULL DEFAULT 0,
                    error_message TEXT NULL,
                    INDEX idx_sr_source_started (source_key, started_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ');

            $pdo->exec('
                CREATE TABLE IF NOT EXISTS source_snapshots (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    source_key VARCHAR(64) NOT NULL,
                    captured_at DATETIME NOT NULL,
                    http_status INT UNSIGNED NOT NULL,
                    payload_sha256 CHAR(64) NOT NULL,
                    byte_size INT UNSIGNED NOT NULL,
                    storage_path VARCHAR(512) NOT NULL,
                    is_valid TINYINT(1) NOT NULL DEFAULT 1,
                    INDEX idx_ss_source (source_key, captured_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ');

            $pdo->exec('
                CREATE TABLE IF NOT EXISTS public_events (
                    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    event_uid VARCHAR(128) NOT NULL UNIQUE,
                    event_type VARCHAR(32) NOT NULL COMMENT "advisory_published|advisory_updated|editorial_correction|source_status",
                    advisory_id INT UNSIGNED NULL,
                    source_key VARCHAR(64) NOT NULL,
                    vendor_advisory_id VARCHAR(128) NULL,
                    system_label VARCHAR(191) NOT NULL,
                    release_label VARCHAR(128) NULL,
                    cve_list TEXT NULL,
                    fixed_versions_summary TEXT NULL,
                    vendor_severity VARCHAR(32) NULL,
                    vendor_published_at DATETIME NULL,
                    captured_at DATETIME NOT NULL,
                    verification_status VARCHAR(32) NOT NULL DEFAULT "verified",
                    fetch_method VARCHAR(64) NOT NULL,
                    source_url VARCHAR(512) NOT NULL,
                    revision_number INT UNSIGNED NOT NULL DEFAULT 1,
                    revision_of_id BIGINT UNSIGNED NULL,
                    revision_reason TEXT NULL,
                    previous_values_json TEXT NULL,
                    new_values_json TEXT NULL,
                    content_hash CHAR(64) NOT NULL,
                    created_at DATETIME NOT NULL,
                    INDEX idx_pe_captured (captured_at),
                    INDEX idx_pe_type (event_type),
                    INDEX idx_pe_advisory (advisory_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ');

            $pdo->exec('
                CREATE TABLE IF NOT EXISTS subscriptions (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    email_hmac CHAR(64) NOT NULL UNIQUE,
                    email_encrypted TEXT NOT NULL,
                    product_filter VARCHAR(64) NULL,
                    severity_filter VARCHAR(32) NULL,
                    consent_given_at DATETIME NOT NULL,
                    confirmed_at DATETIME NULL,
                    confirm_token CHAR(64) NOT NULL,
                    unsubscribe_token CHAR(64) NOT NULL UNIQUE,
                    unsubscribed_at DATETIME NULL,
                    created_at DATETIME NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ');

            $pdo->exec('
                CREATE TABLE IF NOT EXISTS rate_limits (
                    bucket_key VARCHAR(128) PRIMARY KEY,
                    hits INT UNSIGNED NOT NULL DEFAULT 0,
                    window_start INT UNSIGNED NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ');

            $pdo->exec('
                CREATE TABLE IF NOT EXISTS audit_logs (
                    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    actor VARCHAR(64) NOT NULL,
                    action VARCHAR(64) NOT NULL,
                    target_ref VARCHAR(128) NULL,
                    details_redacted TEXT NULL,
                    created_at DATETIME NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ');
        } else {
            $pdo->exec('
                CREATE TABLE IF NOT EXISTS source_catalog (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    source_key TEXT NOT NULL UNIQUE,
                    name TEXT NOT NULL,
                    family TEXT NOT NULL,
                    vendor_name TEXT NOT NULL,
                    feed_url TEXT NOT NULL,
                    allowed_host TEXT NOT NULL,
                    fetch_method TEXT NOT NULL,
                    automation_status TEXT NOT NULL DEFAULT "automated",
                    sla_minutes INTEGER NOT NULL DEFAULT 120,
                    license_terms TEXT NOT NULL,
                    known_gaps TEXT NULL,
                    etag TEXT NULL,
                    last_modified TEXT NULL,
                    last_checked_at TEXT NULL,
                    last_success_at TEXT NULL,
                    status TEXT NOT NULL DEFAULT "pending",
                    last_error TEXT NULL,
                    is_enabled INTEGER NOT NULL DEFAULT 1
                )
            ');

            $pdo->exec('
                CREATE TABLE IF NOT EXISTS source_runs (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    source_key TEXT NOT NULL,
                    started_at TEXT NOT NULL,
                    finished_at TEXT NULL,
                    status TEXT NOT NULL,
                    http_status INTEGER NULL,
                    items_fetched INTEGER NOT NULL DEFAULT 0,
                    items_upserted INTEGER NOT NULL DEFAULT 0,
                    events_emitted INTEGER NOT NULL DEFAULT 0,
                    error_message TEXT NULL
                )
            ');

            $pdo->exec('
                CREATE TABLE IF NOT EXISTS source_snapshots (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    source_key TEXT NOT NULL,
                    captured_at TEXT NOT NULL,
                    http_status INTEGER NOT NULL,
                    payload_sha256 TEXT NOT NULL,
                    byte_size INTEGER NOT NULL,
                    storage_path TEXT NOT NULL,
                    is_valid INTEGER NOT NULL DEFAULT 1
                )
            ');

            $pdo->exec('
                CREATE TABLE IF NOT EXISTS public_events (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    event_uid TEXT NOT NULL UNIQUE,
                    event_type TEXT NOT NULL,
                    advisory_id INTEGER NULL,
                    source_key TEXT NOT NULL,
                    vendor_advisory_id TEXT NULL,
                    system_label TEXT NOT NULL,
                    release_label TEXT NULL,
                    cve_list TEXT NULL,
                    fixed_versions_summary TEXT NULL,
                    vendor_severity TEXT NULL,
                    vendor_published_at TEXT NULL,
                    captured_at TEXT NOT NULL,
                    verification_status TEXT NOT NULL DEFAULT "verified",
                    fetch_method TEXT NOT NULL,
                    source_url TEXT NOT NULL,
                    revision_number INTEGER NOT NULL DEFAULT 1,
                    revision_of_id INTEGER NULL,
                    revision_reason TEXT NULL,
                    previous_values_json TEXT NULL,
                    new_values_json TEXT NULL,
                    content_hash TEXT NOT NULL,
                    created_at TEXT NOT NULL
                )
            ');
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_pe_captured ON public_events(captured_at)');

            $pdo->exec('
                CREATE TABLE IF NOT EXISTS subscriptions (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    email_hmac TEXT NOT NULL UNIQUE,
                    email_encrypted TEXT NOT NULL,
                    product_filter TEXT NULL,
                    severity_filter TEXT NULL,
                    consent_given_at TEXT NOT NULL,
                    confirmed_at TEXT NULL,
                    confirm_token TEXT NOT NULL,
                    unsubscribe_token TEXT NOT NULL UNIQUE,
                    unsubscribed_at TEXT NULL,
                    created_at TEXT NOT NULL
                )
            ');

            $pdo->exec('
                CREATE TABLE IF NOT EXISTS rate_limits (
                    bucket_key TEXT PRIMARY KEY,
                    hits INTEGER NOT NULL DEFAULT 0,
                    window_start INTEGER NOT NULL
                )
            ');

            $pdo->exec('
                CREATE TABLE IF NOT EXISTS audit_logs (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    actor TEXT NOT NULL,
                    action TEXT NOT NULL,
                    target_ref TEXT NULL,
                    details_redacted TEXT NULL,
                    created_at TEXT NOT NULL
                )
            ');
        }
    },
    'down' => static function (PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS audit_logs');
        $pdo->exec('DROP TABLE IF EXISTS rate_limits');
        $pdo->exec('DROP TABLE IF EXISTS subscriptions');
        $pdo->exec('DROP TABLE IF EXISTS public_events');
        $pdo->exec('DROP TABLE IF EXISTS source_snapshots');
        $pdo->exec('DROP TABLE IF EXISTS source_runs');
        $pdo->exec('DROP TABLE IF EXISTS source_catalog');
    },
];
