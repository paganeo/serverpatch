<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Database\Migrator;
use App\Ingest\SafeHttpClient;
use App\Services\SitemapService;
use Database\Seeds\CatalogSeeder;
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class SecurityAndSitemapTest extends TestCase
{
    public function testSsrfBlocksHttpAndMismatchedHost(): void
    {
        $client = new SafeHttpClient();
        $this->expectException(RuntimeException::class);
        $client->fetch('http://ubuntu.com/security/notices.json', 'ubuntu.com');
    }

    public function testSsrfBlocksNonAllowlistedHost(): void
    {
        $client = new SafeHttpClient();
        $this->expectException(RuntimeException::class);
        $client->fetch('https://127.0.0.1/secret', 'ubuntu.com');
    }

    public function testSitemapUsesCanonicalDomainAndExcludesAdmin(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        (new Migrator($pdo, dirname(__DIR__, 2) . '/database/migrations'))->migrate();
        CatalogSeeder::run($pdo);

        $xml = (new SitemapService($pdo))->generate();
        $this->assertStringContainsString('https://serverpatch.locall.host/', $xml);
        $this->assertStringContainsString('https://serverpatch.locall.host/releases/ubuntu-24-04', $xml);
        $this->assertStringNotContainsString('/admin', $xml);
        $this->assertStringNotContainsString('/check', $xml);
    }
}
