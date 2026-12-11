<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Database\Migrator;
use App\Ingest\Connectors\CisaKevConnector;
use App\Ingest\Connectors\FreeBsdConnector;
use App\Ingest\Connectors\MsrcConnector;
use App\Ingest\Connectors\NvdConnector;
use App\Ingest\Connectors\RedHatConnector;
use App\Ingest\Connectors\UbuntuUsnConnector;
use App\Ingest\IngestOrchestrator;
use App\Ingest\PublicEventLog;
use App\Services\AdvisoryQueryService;
use Database\Seeds\CatalogSeeder;
use PDO;
use PHPUnit\Framework\TestCase;

final class IngestAndAuditTest extends TestCase
{
    private PDO $pdo;
    private string $tmpStorage;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->pdo->exec('PRAGMA foreign_keys = ON;');
        Connection::setInstance($this->pdo);

        $migrator = new Migrator($this->pdo, dirname(__DIR__, 2) . '/database/migrations');
        $migrator->migrate();
        CatalogSeeder::run($this->pdo);

        $this->tmpStorage = sys_get_temp_dir() . '/spa_test_' . bin2hex(random_bytes(4));
        mkdir($this->tmpStorage, 0750, true);
    }

    public function testUbuntuIdempotencyAndBackportCheck(): void
    {
        $fixture = json_encode([
            'notices' => [
                [
                    'id' => 'USN-7000-1',
                    'title' => 'OpenSSL vulnerability',
                    'description' => 'A flaw was discovered in OpenSSL.',
                    'priority' => 'high',
                    'timestamp' => 1730000000,
                    'cves' => ['CVE-2024-9999'],
                    'release_packages' => [
                        'jammy' => [
                            ['name' => 'openssl', 'version' => '3.0.2-0ubuntu1.18'],
                        ],
                    ],
                ],
            ],
        ]);

        $conn = new UbuntuUsnConnector($this->pdo);
        $first = $conn->ingest((string) $fixture, 1);
        $this->assertSame(1, $first['upserted']);
        $this->assertSame(1, $first['events']);

        // Second identical run must be idempotent (0 new upserts, 0 duplicate events)
        $second = $conn->ingest((string) $fixture, 2);
        $this->assertSame(0, $second['upserted']);
        $this->assertSame(0, $second['events']);

        $queries = new AdvisoryQueryService($this->pdo);
        $check = $queries->checkPackageVersion('ubuntu-server', 'ubuntu-22-04', 'openssl', '3.0.2-0ubuntu1.15');
        $this->assertSame('patch_published', $check['status']);

        $eol = $queries->checkPackageVersion('debian', 'debian-10', 'openssl', '1.1.1');
        $this->assertSame('unsupported_release', $eol['status']);

        $none = $queries->checkPackageVersion('ubuntu-server', 'ubuntu-22-04', 'nonexistent-pkg', '1.0');
        $this->assertSame('no_patch_identified', $none['status']);

        // Queries must never be logged in public_events or audit_logs
        $this->assertSame(0, (int) $this->pdo->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn());
    }

    public function testRedHatUnpatchedAndNvdDiscrepancyAndAppendOnlyCorrection(): void
    {
        $rhFixture = json_encode([
            [
                'CVE' => 'CVE-2024-8888',
                'severity' => 'moderate',
                'public_date' => '2026-12-01T00:00:00Z',
                'bugzilla_description' => 'Unpatched kernel flaw',
                'advisories' => [],
                'affected_packages' => ['kernel-5.14.0'],
            ],
        ]);
        $rh = new RedHatConnector($this->pdo);
        $res = $rh->ingest((string) $rhFixture, 1);
        $this->assertSame(1, $res['upserted']);

        // NVD rates same CVE as critical -> discrepancy flagged
        $nvdFixture = json_encode([
            'vulnerabilities' => [
                [
                    'cve' => [
                        'id' => 'CVE-2024-8888',
                        'descriptions' => [['lang' => 'en', 'value' => 'Critical flaw']],
                        'metrics' => [
                            'cvssMetricV31' => [
                                ['cvssData' => ['baseScore' => 9.8, 'baseSeverity' => 'CRITICAL', 'vectorString' => 'CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:H']],
                            ],
                        ],
                    ],
                ],
            ],
        ]);
        (new NvdConnector($this->pdo))->ingest((string) $nvdFixture, 2);

        $disc = (int) $this->pdo->query('SELECT COUNT(*) FROM advisory_cves WHERE has_discrepancy = 1')->fetchColumn();
        $this->assertSame(1, $disc);

        // Append-only editorial correction creates rev #2
        $advId = (int) $this->pdo->query('SELECT id FROM advisories LIMIT 1')->fetchColumn();
        (new PublicEventLog($this->pdo))->emitCorrection($advId, 'Vendor confirmed fix', ['patch_status' => 'unpatched'], ['patch_status' => 'published'], 'https://access.redhat.com/security/cve/CVE-2024-8888');
        $eventsCount = (int) $this->pdo->query("SELECT COUNT(*) FROM public_events WHERE advisory_id = {$advId}")->fetchColumn();
        $this->assertSame(2, $eventsCount);
    }

    public function testMsrcFreeBsdAndCisaKevConnectors(): void
    {
        $msrc = json_encode([
            'value' => [
                ['ID' => '2026-Dec', 'DocumentTitle' => 'December 2026 Security Updates', 'InitialReleaseDate' => '2026-12-08T08:00:00Z', 'Severity' => 'Critical'],
            ],
        ]);
        $this->assertSame(1, (new MsrcConnector($this->pdo))->ingest((string) $msrc, 1)['upserted']);

        $freebsdXml = '<rss><channel><item><title>FreeBSD-SA-26:01.openssl</title><link>https://www.freebsd.org/security/advisories/FreeBSD-SA-26:01.openssl.asc</link><pubDate>Tue, 08 Dec 2026 00:00:00 GMT</pubDate><description>Fix CVE-2024-9999</description></item></channel></rss>';
        $this->assertSame(1, (new FreeBsdConnector($this->pdo))->ingest($freebsdXml, 2)['upserted']);

        $kev = json_encode([
            'vulnerabilities' => [
                ['cveID' => 'CVE-2024-9999', 'dateAdded' => '2026-12-01', 'dueDate' => '2026-12-22', 'knownRansomwareCampaignUse' => 'Known', 'shortDescription' => 'Actively exploited'],
            ],
        ]);
        $this->assertSame(1, (new CisaKevConnector($this->pdo))->ingest((string) $kev, 3)['upserted']);
    }

    public function testFailedSourcePreservesPreviousData(): void
    {
        $msrc = json_encode([
            'value' => [
                ['ID' => '2026-Dec', 'DocumentTitle' => 'Dec 2026', 'InitialReleaseDate' => '2026-12-08T08:00:00Z'],
            ],
        ]);
        (new MsrcConnector($this->pdo))->ingest((string) $msrc, 1);

        $orch = new IngestOrchestrator($this->pdo, $this->tmpStorage);
        $src = $this->pdo->query("SELECT * FROM source_catalog WHERE source_key = 'msrc_cvrf'")->fetch();
        // Force invalid URL to simulate upstream failure without hitting network
        $src['feed_url'] = 'http://127.0.0.1/bad';
        $res = $orch->runSource($src);
        $this->assertSame('failed', $res['status']);
        // Previous advisory remains intact
        $this->assertSame(1, (int) $this->pdo->query("SELECT COUNT(*) FROM advisories WHERE source_key = 'msrc_cvrf'")->fetchColumn());
    }
}
