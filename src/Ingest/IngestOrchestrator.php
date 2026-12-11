<?php

declare(strict_types=1);

namespace App\Ingest;

use App\Ingest\Connectors\CisaKevConnector;
use App\Ingest\Connectors\FreeBsdConnector;
use App\Ingest\Connectors\MsrcConnector;
use App\Ingest\Connectors\NvdConnector;
use App\Ingest\Connectors\RedHatConnector;
use App\Ingest\Connectors\UbuntuUsnConnector;
use PDO;
use Throwable;

final class IngestOrchestrator
{
    private SafeHttpClient $http;
    private SnapshotStore $snapshots;

    /** @var array<string, ConnectorInterface> */
    private array $connectors = [];

    public function __construct(
        private readonly PDO $pdo,
        private readonly string $storageBase,
        ?SafeHttpClient $http = null
    ) {
        $this->http = $http ?? new SafeHttpClient();
        $this->snapshots = new SnapshotStore($pdo, $storageBase);

        $list = [
            new UbuntuUsnConnector($pdo),
            new RedHatConnector($pdo),
            new MsrcConnector($pdo),
            new FreeBsdConnector($pdo),
            new CisaKevConnector($pdo),
            new NvdConnector($pdo),
        ];
        foreach ($list as $c) {
            $this->connectors[$c->sourceKey()] = $c;
        }
    }

    public function runAll(?string $onlySourceKey = null): array
    {
        $lockDir = $this->storageBase . DIRECTORY_SEPARATOR . 'locks';
        if (!is_dir($lockDir)) {
            mkdir($lockDir, 0750, true);
        }
        $lockFile = fopen($lockDir . DIRECTORY_SEPARATOR . 'ingest.lock', 'c+');
        if ($lockFile === false || !flock($lockFile, LOCK_EX | LOCK_NB)) {
            return ['status' => 'skipped', 'reason' => 'Another ingestion worker is currently running.'];
        }

        try {
            $sql = 'SELECT * FROM source_catalog WHERE is_enabled = 1 AND automation_status = "automated"';
            $params = [];
            if ($onlySourceKey !== null && $onlySourceKey !== '') {
                $sql .= ' AND source_key = :sk';
                $params[':sk'] = $onlySourceKey;
            }
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $sources = $stmt->fetchAll();

            $results = [];
            foreach ($sources as $src) {
                $results[$src['source_key']] = $this->runSource($src);
            }
            return ['status' => 'completed', 'timestamp_utc' => gmdate('Y-m-d\TH:i:s\Z'), 'sources' => $results];
        } finally {
            flock($lockFile, LOCK_UN);
            fclose($lockFile);
        }
    }

    public function runSource(array $src): array
    {
        $key = (string) $src['source_key'];
        if (!isset($this->connectors[$key])) {
            return ['status' => 'skipped', 'reason' => 'No connector registered'];
        }

        $startedAt = gmdate('Y-m-d H:i:s');
        $runStmt = $this->pdo->prepare('INSERT INTO source_runs (source_key, started_at, status) VALUES (:sk, :started, "running")');
        $runStmt->execute([':sk' => $key, ':started' => $startedAt]);
        $runId = (int) $this->pdo->lastInsertId();

        try {
            $resp = $this->http->fetch(
                (string) $src['feed_url'],
                (string) $src['allowed_host'],
                $src['etag'] ?: null,
                $src['last_modified'] ?: null
            );

            $status = (int) $resp['status'];
            if ($status === 304) {
                $this->finishRun($runId, 'not_modified', 304, 0, 0, 0, null);
                $this->updateCatalog($key, 'healthy', $resp['etag'], $resp['last_modified'], null, true);
                return ['status' => 'not_modified', 'http_status' => 304];
            }

            if ($status < 200 || $status >= 300 || trim($resp['body']) === '') {
                throw new \RuntimeException("Unexpected HTTP {$status} or empty body from {$key}");
            }

            $snapshotId = $this->snapshots->save($key, $status, $resp['body'], true);
            $stats = $this->connectors[$key]->ingest($resp['body'], $snapshotId);

            $this->finishRun($runId, 'success', $status, $stats['fetched'], $stats['upserted'], $stats['events'], null);
            $this->updateCatalog($key, 'healthy', $resp['etag'], $resp['last_modified'], null, true);

            return [
                'status' => 'success',
                'http_status' => $status,
                'fetched' => $stats['fetched'],
                'upserted' => $stats['upserted'],
                'events' => $stats['events'],
            ];
        } catch (Throwable $e) {
            // Preserve previous valid data! Mark source stale/error without deleting prior records.
            $errMsg = mb_substr($e->getMessage(), 0, 500);
            $this->finishRun($runId, 'failed', null, 0, 0, 0, $errMsg);
            $this->updateCatalog($key, 'error', null, null, $errMsg, false);
            $this->logError($key, $errMsg);

            return ['status' => 'failed', 'error' => $errMsg];
        }
    }

    private function finishRun(int $runId, string $status, ?int $httpStatus, int $fetched, int $upserted, int $events, ?string $err): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE source_runs SET finished_at = :fin, status = :st, http_status = :http, items_fetched = :f, items_upserted = :u, events_emitted = :e, error_message = :err WHERE id = :id'
        );
        $stmt->execute([
            ':fin' => gmdate('Y-m-d H:i:s'),
            ':st' => $status,
            ':http' => $httpStatus,
            ':f' => $fetched,
            ':u' => $upserted,
            ':e' => $events,
            ':err' => $err,
            ':id' => $runId,
        ]);
    }

    private function updateCatalog(string $key, string $status, ?string $etag, ?string $lastMod, ?string $err, bool $success): void
    {
        $now = gmdate('Y-m-d H:i:s');
        if ($success) {
            $stmt = $this->pdo->prepare(
                'UPDATE source_catalog SET status = :st, etag = COALESCE(:etag, etag), last_modified = COALESCE(:lm, last_modified), last_checked_at = :now, last_success_at = :now2, last_error = NULL WHERE source_key = :sk'
            );
            $stmt->execute([':st' => $status, ':etag' => $etag, ':lm' => $lastMod, ':now' => $now, ':now2' => $now, ':sk' => $key]);
        } else {
            $stmt = $this->pdo->prepare(
                'UPDATE source_catalog SET status = :st, last_checked_at = :now, last_error = :err WHERE source_key = :sk'
            );
            $stmt->execute([':st' => $status, ':now' => $now, ':err' => $err, ':sk' => $key]);
        }
    }

    private function logError(string $sourceKey, string $message): void
    {
        $logDir = $this->storageBase . DIRECTORY_SEPARATOR . 'logs';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0750, true);
        }
        $line = json_encode([
            'ts_utc' => gmdate('Y-m-d\TH:i:s\Z'),
            'level' => 'error',
            'component' => 'ingest',
            'source_key' => $sourceKey,
            'message' => $message,
        ], JSON_UNESCAPED_SLASHES);
        file_put_contents($logDir . DIRECTORY_SEPARATOR . 'worker.log', $line . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}
