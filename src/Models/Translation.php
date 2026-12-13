<?php

declare(strict_types=1);

namespace SolutionForest\Translatable\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property int|string $translatable_id
 * @property string $translatable_type
 * @property string $lang
 * @property string $searchable
 * @property string|null $content
 * @property string $content_key
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Translation extends Model
{
    protected $table = 'sf_translations';

    protected $fillable = ['lang', 'content', 'searchable'];

    public static function getCacheKeyByOneLanguage(self $model): string
    {
        return self::getCacheKeyByOneLanguageFromValue($model->translatable_id, $model->translatable_type, $model->lang, $model->content_key);
    }

    public static function getCacheKeyByOneLanguageFromValue(int|string $translatable_id, string $translatable_type, string $lang, string $content_key): string
    {
        return 'translation_' . $translatable_id . '_' . $translatable_type . '_' . $lang . '_' . $content_key;
    }

    public static function getCacheKey(self $model): string
    {
        return self::getCacheKeyFromValue($model->translatable_id, $model->translatable_type, $model->content_key);
    }

    public static function getCacheKeyFromValue(int|string $translatable_id, string $translatable_type, string $content_key): string
    {
        return 'translation_' . $translatable_id . '_' . $translatable_type . '_' . $content_key;
    }

    protected static function booted(): void
    {
        $forget = static function (self $model): void {
            Cache::forget(self::getCacheKey($model));
            Cache::forget(self::getCacheKeyByOneLanguage($model));
        };

        static::saved($forget);
        static::deleted($forget);
    }
}
