<?php

declare(strict_types=1);

namespace SolutionForest\Translatable;

class HasTranslationsConfig
{
    /** Locale used when `app.locale` is not configured. */
    public static string $defaultLocale = 'zh-TW';

    /** When true, `toArray()` returns all translations of a translatable attribute instead of the current one. */
    public static bool $modifyToArrayAttributes = false;

    /** When true, stored translations are always read from the database instead of the cache. */
    public static bool $disableCache = false;

    public static function setModifyToArrayAttributes(bool $canModify): void
    {
        self::$modifyToArrayAttributes = $canModify;
    }

    public static function setDefaultLocale(string $locale): void
    {
        self::$defaultLocale = $locale;
    }

    public static function setDisableCache(bool $cache): void
    {
        self::$disableCache = $cache;
    }
}
