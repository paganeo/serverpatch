<?php

declare(strict_types=1);

namespace App\Ingest;

interface ConnectorInterface
{
    public function sourceKey(): string;

    /**
     * Parse raw payload and return normalized stats: ['fetched' => int, 'upserted' => int, 'events' => int]
     */
    public function ingest(string $rawBody, int $snapshotId): array;
}
