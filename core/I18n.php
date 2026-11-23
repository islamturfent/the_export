<?php

declare(strict_types=1);

namespace Core;

class I18n
{
    private static string $locale = 'en';
    private static array $translations = [];

    public static function init(): void
    {
        $config = require __DIR__ . '/../config/app.php';
        $sessionLocale = Session::get('locale');

        if ($sessionLocale && in_array($sessionLocale, $config['supported_locales'], true)) {
            self::$locale = $sessionLocale;
        } else {
            self::$locale = $config['default_locale'] ?? 'en';
        }

        $file = __DIR__ . "/../lang/" . self::$locale . ".php";
        if (file_exists($file)) {
            self::$translations = require $file;
        }
    }

    public static function setLocale(string $locale): void
    {
        $config = require __DIR__ . '/../config/app.php';
        if (in_array($locale, $config['supported_locales'], true)) {
            self::$locale = $locale;
            Session::set('locale', $locale);
            $file = __DIR__ . "/../lang/{$locale}.php";
            if (file_exists($file)) {
                self::$translations = require $file;
            }
        }
    }

    public static function getLocale(): string
    {
        return self::$locale;
    }

    public static function trans(string $key, array $replace = []): string
    {
        $text = self::$translations[$key] ?? $key;
        foreach ($replace as $placeholder => $val) {
            $text = str_replace(':' . $placeholder, (string)$val, $text);
        }
        return $text;
    }
}

