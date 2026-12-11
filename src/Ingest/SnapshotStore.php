<?php

declare(strict_types=1);

namespace App\Ingest;

use PDO;

final class SnapshotStore
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $storageBase
    ) {
    }

    public function save(string $sourceKey, int $httpStatus, string $body, bool $isValid = true): int
    {
        $safeKey = preg_replace('/[^a-z0-9_-]/i', '_', $sourceKey) ?? 'unknown';
        $dir = $this->storageBase . DIRECTORY_SEPARATOR . 'snapshots' . DIRECTORY_SEPARATOR . $safeKey;
        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
        }

        $sha256 = hash('sha256', $body);
        $timestamp = gmdate('Ymd\THis\Z');
        $filename = "{$timestamp}_{$sha256}.raw";
        $fullPath = $dir . DIRECTORY_SEPARATOR . $filename;
        file_put_contents($fullPath, $body);

        $relPath = "snapshots/{$safeKey}/{$filename}";
        $stmt = $this->pdo->prepare(
            'INSERT INTO source_snapshots (source_key, captured_at, http_status, payload_sha256, byte_size, storage_path, is_valid)
             VALUES (:source_key, :captured_at, :http_status, :sha256, :byte_size, :storage_path, :is_valid)'
        );
        $stmt->execute([
            ':source_key' => $sourceKey,
            ':captured_at' => gmdate('Y-m-d H:i:s'),
            ':http_status' => $httpStatus,
            ':sha256' => $sha256,
            ':byte_size' => strlen($body),
            ':storage_path' => $relPath,
            ':is_valid' => $isValid ? 1 : 0,
        ]);

        return (int) $this->pdo->lastInsertId();
    }
}
