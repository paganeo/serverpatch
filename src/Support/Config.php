<?php

declare(strict_types=1);

namespace App\Support;

final class Config
{
    public static function appName(): string
    {
        return Env::get('APP_NAME', 'Server Patch Atlas') ?? 'Server Patch Atlas';
    }

    public static function appUrl(): string
    {
        return rtrim(Env::get('APP_URL', 'https://serverpatch.locall.host') ?? 'https://serverpatch.locall.host', '/');
    }

    public static function appEnv(): string
    {
        return Env::get('APP_ENV', 'production') ?? 'production';
    }

    public static function isDebug(): bool
    {
        return Env::bool('APP_DEBUG', false);
    }

    public static function appKey(): string
    {
        return Env::get('APP_KEY', 'dev-insecure-fallback-key-change-in-production') ?? '';
    }

    public static function defaultLang(): string
    {
        return Env::get('APP_DEFAULT_LANG', 'en') ?? 'en';
    }

    public static function ingestIntervalMinutes(): int
    {
        return max(15, Env::int('INGEST_INTERVAL_MINUTES', 60));
    }

    public static function ga4MeasurementId(): ?string
    {
        if (!Env::bool('GA4_ENABLED', false)) {
            return null;
        }
        $id = Env::get('GA4_MEASUREMENT_ID');
        if ($id === null || !preg_match('/^G-[A-Z0-9]{6,16}$/', $id)) {
            return null;
        }
        return $id;
    }

    public static function adsenseClientId(): ?string
    {
        $id = Env::get('ADSENSE_CLIENT_ID');
        if ($id === null || !preg_match('/^ca-pub-\d{10,20}$/', $id)) {
            return null;
        }
        return $id;
    }

    public static function adsenseEnabled(): bool
    {
        return Env::bool('ADSENSE_ENABLED', false);
    }

    public static function adsensePublisherId(): ?string
    {
        $id = Env::get('ADSENSE_PUBLISHER_ID');
        if ($id === null || !preg_match('/^pub-\d{10,20}$/', $id)) {
            return null;
        }
        return $id;
    }

    public static function securityContactEmail(): string
    {
        return Env::get('SECURITY_CONTACT_EMAIL', 'security@serverpatch.locall.host') ?? 'security@serverpatch.locall.host';
    }
}
