<?php

declare(strict_types=1);

namespace App\Support;

final class I18n
{
    private static string $lang = 'en';
    private static array $messages = [];

    public static function init(?string $lang = null): void
    {
        $candidate = $lang ?: ($_GET['lang'] ?? $_COOKIE['spa_lang'] ?? Config::defaultLang());
        $candidate = in_array($candidate, ['en', 'es'], true) ? $candidate : 'en';
        self::$lang = $candidate;

        $file = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR . 'lang' . DIRECTORY_SEPARATOR . $candidate . '.php';
        if (is_file($file)) {
            $loaded = require $file;
            if (is_array($loaded)) {
                self::$messages = $loaded;
            }
        }
    }

    public static function lang(): string
    {
        return self::$lang;
    }

    public static function t(string $key, ?string $fallback = null): string
    {
        return (string) (self::$messages[$key] ?? $fallback ?? $key);
    }
}
