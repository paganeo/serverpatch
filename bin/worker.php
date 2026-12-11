#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Hourly ingestion & sitemap worker.
 * Cron example (every hour at minute 5):
 *   5 * * * * /usr/bin/php /path/to/serverpatch/bin/worker.php >> /path/to/serverpatch/storage/logs/cron.log 2>&1
 */

require __DIR__ . '/../vendor/autoload.php';

use App\Database\Connection;
use App\Ingest\IngestOrchestrator;
use App\Services\SitemapService;
use App\Support\Env;

$baseDir = dirname(__DIR__);
Env::load($baseDir);

$pdo = Connection::get(false);
$orchestrator = new IngestOrchestrator($pdo, $baseDir . DIRECTORY_SEPARATOR . 'storage');
$result = $orchestrator->runAll($argv[1] ?? null);
$newsResult = (new \App\Ingest\NewsIngestor($pdo))->runAll();

$sitemapXml = (new SitemapService($pdo))->generate();
file_put_contents($baseDir . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'sitemap.xml', $sitemapXml);

echo json_encode(['advisories' => $result, 'news' => $newsResult], JSON_UNESCAPED_SLASHES) . PHP_EOL;
