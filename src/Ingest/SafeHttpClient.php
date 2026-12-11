<?php

declare(strict_types=1);

namespace App\Ingest;

use App\Support\Env;
use RuntimeException;

final class SafeHttpClient
{
    public function fetch(
        string $url,
        string $allowedHost,
        ?string $etag = null,
        ?string $lastModified = null
    ): array {
        $parts = parse_url($url);
        if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https') {
            throw new RuntimeException('Only HTTPS URLs are permitted.');
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        if ($host === '' || $host !== strtolower($allowedHost)) {
            throw new RuntimeException("Host '{$host}' is not in the source allowlist ('{$allowedHost}').");
        }

        $this->assertPublicDns($host);

        $maxBytes = Env::int('INGEST_MAX_BYTES', 15728640);
        $timeout = Env::int('INGEST_TIMEOUT_SECONDS', 25);
        $userAgent = Env::get('INGEST_USER_AGENT', 'ServerPatchAtlas/1.0 (+https://serverpatch.locall.host/sources)') ?? 'ServerPatchAtlas/1.0';

        $headers = [
            'Accept: application/json, application/xml, text/xml, */*;q=0.8',
            'User-Agent: ' . $userAgent,
        ];
        if ($etag) {
            $headers[] = 'If-None-Match: ' . $etag;
        }
        if ($lastModified) {
            $headers[] = 'If-Modified-Since: ' . $lastModified;
        }

        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('Failed to initialize cURL.');
        }

        $respHeaders = [];
        $body = '';
        $abortedForSize = false;

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_FOLLOWLOCATION => false, // prevent open-redirect SSRF
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_HEADERFUNCTION => static function ($curl, string $headerLine) use (&$respHeaders): int {
                $len = strlen($headerLine);
                $parts = explode(':', $headerLine, 2);
                if (count($parts) === 2) {
                    $respHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }
                return $len;
            },
            CURLOPT_WRITEFUNCTION => static function ($curl, string $chunk) use (&$body, $maxBytes, &$abortedForSize): int {
                if (strlen($body) + strlen($chunk) > $maxBytes) {
                    $abortedForSize = true;
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);

        $ok = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($abortedForSize) {
            throw new RuntimeException("Response exceeded max allowed size of {$maxBytes} bytes.");
        }
        if ($ok === false && $errno !== 0) {
            throw new RuntimeException("HTTP fetch failed ({$errno}): {$error}");
        }

        return [
            'status' => $status,
            'headers' => $respHeaders,
            'body' => $body,
            'etag' => $respHeaders['etag'] ?? null,
            'last_modified' => $respHeaders['last-modified'] ?? null,
            'retry_after' => $respHeaders['retry-after'] ?? null,
        ];
    }

    private function assertPublicDns(string $host): void
    {
        $records = @dns_get_record($host, DNS_A + DNS_AAAA);
        if (!is_array($records) || empty($records)) {
            $ip = gethostbyname($host);
            if ($ip === $host) {
                throw new RuntimeException("DNS resolution failed for {$host}");
            }
            $records = [['ip' => $ip]];
        }

        foreach ($records as $rec) {
            $ip = $rec['ip'] ?? $rec['ipv6'] ?? null;
            if (!$ip) {
                continue;
            }
            $valid = filter_var(
                $ip,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            );
            if ($valid === false) {
                throw new RuntimeException("SSRF protection blocked non-public IP for {$host}");
            }
        }
    }
}
