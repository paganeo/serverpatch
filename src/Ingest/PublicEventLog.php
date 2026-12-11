<?php

declare(strict_types=1);

namespace App\Ingest;

use PDO;

final class PublicEventLog
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function emitAdvisoryEvent(array $data): bool
    {
        $normalized = [
            'source_key' => $data['source_key'],
            'vendor_advisory_id' => $data['vendor_advisory_id'],
            'system_label' => $data['system_label'],
            'release_label' => $data['release_label'] ?? null,
            'cve_list' => $data['cve_list'] ?? '',
            'fixed_versions_summary' => $data['fixed_versions_summary'] ?? '',
            'vendor_severity' => $data['vendor_severity'] ?? 'unknown',
            'vendor_published_at' => $data['vendor_published_at'] ?? null,
            'source_url' => $data['source_url'],
        ];
        ksort($normalized);
        $contentHash = hash('sha256', (string) json_encode($normalized, JSON_UNESCAPED_SLASHES));

        $advisoryId = $data['advisory_id'] ?? null;
        if ($advisoryId !== null) {
            $check = $this->pdo->prepare('SELECT id, content_hash, revision_number FROM public_events WHERE advisory_id = :adv ORDER BY id DESC LIMIT 1');
            $check->execute([':adv' => $advisoryId]);
            $last = $check->fetch();
            if ($last && $last['content_hash'] === $contentHash) {
                return false; // Idempotent: no change, do not duplicate event
            }
            $eventType = $last ? 'advisory_updated' : 'advisory_published';
            $revisionNumber = $last ? ((int) $last['revision_number'] + 1) : 1;
            $revisionOfId = $last ? (int) $last['id'] : null;
        } else {
            $eventType = $data['event_type'] ?? 'advisory_published';
            $revisionNumber = 1;
            $revisionOfId = null;
        }

        $eventUid = hash('sha256', $data['source_key'] . '|' . ($data['vendor_advisory_id'] ?? '') . '|r' . $revisionNumber . '|' . $contentHash);
        $now = gmdate('Y-m-d H:i:s');

        $stmt = $this->pdo->prepare(
            'INSERT INTO public_events (
                event_uid, event_type, advisory_id, source_key, vendor_advisory_id,
                system_label, release_label, cve_list, fixed_versions_summary,
                vendor_severity, vendor_published_at, captured_at, verification_status,
                fetch_method, source_url, revision_number, revision_of_id,
                revision_reason, previous_values_json, new_values_json, content_hash, created_at
            ) VALUES (
                :event_uid, :event_type, :advisory_id, :source_key, :vendor_advisory_id,
                :system_label, :release_label, :cve_list, :fixed_versions_summary,
                :vendor_severity, :vendor_published_at, :captured_at, :verification_status,
                :fetch_method, :source_url, :revision_number, :revision_of_id,
                :revision_reason, :previous_values_json, :new_values_json, :content_hash, :created_at
            )'
        );

        $stmt->execute([
            ':event_uid' => $eventUid,
            ':event_type' => $eventType,
            ':advisory_id' => $advisoryId,
            ':source_key' => $data['source_key'],
            ':vendor_advisory_id' => $data['vendor_advisory_id'] ?? null,
            ':system_label' => $data['system_label'],
            ':release_label' => $data['release_label'] ?? null,
            ':cve_list' => $data['cve_list'] ?? null,
            ':fixed_versions_summary' => $data['fixed_versions_summary'] ?? null,
            ':vendor_severity' => $data['vendor_severity'] ?? 'unknown',
            ':vendor_published_at' => $data['vendor_published_at'] ?? null,
            ':captured_at' => $now,
            ':verification_status' => 'verified',
            ':fetch_method' => $data['fetch_method'] ?? 'https_json',
            ':source_url' => $data['source_url'],
            ':revision_number' => $revisionNumber,
            ':revision_of_id' => $revisionOfId,
            ':revision_reason' => $data['revision_reason'] ?? ($revisionNumber > 1 ? 'Upstream advisory metadata updated' : null),
            ':previous_values_json' => $data['previous_values_json'] ?? null,
            ':new_values_json' => json_encode($normalized, JSON_UNESCAPED_SLASHES),
            ':content_hash' => $contentHash,
            ':created_at' => $now,
        ]);

        return true;
    }

    public function emitCorrection(int $advisoryId, string $reason, array $prevValues, array $newValues, string $sourceUrl): void
    {
        $check = $this->pdo->prepare('SELECT * FROM public_events WHERE advisory_id = :adv ORDER BY id DESC LIMIT 1');
        $check->execute([':adv' => $advisoryId]);
        $last = $check->fetch();
        $rev = $last ? ((int) $last['revision_number'] + 1) : 1;

        $contentHash = hash('sha256', json_encode($newValues, JSON_UNESCAPED_SLASHES) . '|' . $reason);
        $now = gmdate('Y-m-d H:i:s');
        $eventUid = hash('sha256', "correction|{$advisoryId}|r{$rev}|{$contentHash}");

        $stmt = $this->pdo->prepare(
            'INSERT INTO public_events (
                event_uid, event_type, advisory_id, source_key, vendor_advisory_id,
                system_label, release_label, cve_list, fixed_versions_summary,
                vendor_severity, vendor_published_at, captured_at, verification_status,
                fetch_method, source_url, revision_number, revision_of_id,
                revision_reason, previous_values_json, new_values_json, content_hash, created_at
            ) VALUES (
                :event_uid, "editorial_correction", :advisory_id, :source_key, :vendor_advisory_id,
                :system_label, :release_label, :cve_list, :fixed_versions_summary,
                :vendor_severity, :vendor_published_at, :captured_at, "verified",
                "editorial_review", :source_url, :revision_number, :revision_of_id,
                :revision_reason, :previous_values_json, :new_values_json, :content_hash, :created_at
            )'
        );
        $stmt->execute([
            ':event_uid' => $eventUid,
            ':advisory_id' => $advisoryId,
            ':source_key' => $last['source_key'] ?? 'editorial',
            ':vendor_advisory_id' => $last['vendor_advisory_id'] ?? null,
            ':system_label' => $last['system_label'] ?? 'Editorial Correction',
            ':release_label' => $last['release_label'] ?? null,
            ':cve_list' => $last['cve_list'] ?? null,
            ':fixed_versions_summary' => $newValues['fixed_versions_summary'] ?? ($last['fixed_versions_summary'] ?? null),
            ':vendor_severity' => $newValues['vendor_severity'] ?? ($last['vendor_severity'] ?? null),
            ':vendor_published_at' => $last['vendor_published_at'] ?? null,
            ':captured_at' => $now,
            ':source_url' => $sourceUrl,
            ':revision_number' => $rev,
            ':revision_of_id' => $last ? (int) $last['id'] : null,
            ':revision_reason' => $reason,
            ':previous_values_json' => json_encode($prevValues, JSON_UNESCAPED_SLASHES),
            ':new_values_json' => json_encode($newValues, JSON_UNESCAPED_SLASHES),
            ':content_hash' => $contentHash,
            ':created_at' => $now,
        ]);
    }
}
