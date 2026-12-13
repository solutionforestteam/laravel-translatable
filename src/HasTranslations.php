<?php

declare(strict_types=1);

namespace SolutionForest\Translatable;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use SolutionForest\Translatable\Events\TranslationHasBeenSet;
use SolutionForest\Translatable\Exceptions\AttributeIsNotTranslatable;
use SolutionForest\Translatable\Models\Translation;

/**
 * Stores translations of the attributes listed in `$translatable` in the
 * `sf_translations` table.
 *
 * The model's own column keeps the value of the locale that was current when
 * the attribute was last set, and is used as the current-locale value when no
 * translation row exists for it (e.g. data written before the trait was added).
 *
 * Translations set on a model are kept in memory and written to the
 * database when the model is saved.
 *
 * @mixin Model
 */
trait HasTranslations
{
    /**
     * Translations known for this model instance, per attribute and locale.
     *
     * @var array<string, array<string, string|null>>
     */
    protected array $translationValues = [];

    /**
     * Translations that were set but not yet written to the database.
     *
     * @var array<string, array<string, string|null>>
     */
    protected array $pendingTranslations = [];

    /**
     * @return MorphMany<Translation, $this>
     */
    public function translation_relation(): MorphMany
    {
        return $this->morphMany(Translation::class, 'translatable');
    }

    /**
     * Queue a translation to be written when the model is saved.
     */
    public function pushNewTranslation(string $key, bool|int $isSearchable, mixed $content, string $locale): void
    {
        $value = $this->normalizeTranslationValue($content);

        $this->loadTranslationValues($key);
        $this->translationValues[$key][$locale] = $value;
        $this->pendingTranslations[$key][$locale] = $value;
    }

    /**
     * @param  string  $key
     */
    public function getAttributeValue($key): mixed
    {
        if (! $this->isTranslatableAttribute($key)) {
            return parent::getAttributeValue($key);
        }

        return $this->getTranslation($key, $this->getLocale());
    }

    /**
     * @param  string  $key
     * @param  mixed  $value
     */
    public function setAttribute($key, $value): mixed
    {
        if (! $this->isTranslatableAttribute($key)) {
            return parent::setAttribute($key, $value);
        }

        if (is_array($value)) {
            /** @var array<string, mixed> $value */
            return $this->setTranslations($key, $value);
        }

        return $this->setTranslation($key, $this->getLocale(), $value);
    }

    public function translate(string $key, string $locale = '', bool $useFallbackLocale = true): mixed
    {
        return $this->getTranslation($key, $locale !== '' ? $locale : $this->getLocale(), $useFallbackLocale);
    }

    public function getTranslation(string $key, string $locale, bool $useFallbackLocale = true): mixed
    {
        $locale = $this->normalizeLocale($key, $locale, $useFallbackLocale);
        $translation = $this->getTranslations($key)[$locale] ?? '';

        if ($this->hasGetMutator($key)) {
            return $this->mutateAttribute($key, $translation);
        }

        return $translation;
    }

    public function getTranslationWithFallback(string $key, string $locale): mixed
    {
        return $this->getTranslation($key, $locale, true);
    }

    public function getTranslationWithoutFallback(string $key, string $locale): mixed
    {
        return $this->getTranslation($key, $locale, false);
    }

    /**
     * Return the stored translation row for an attribute, or a new unsaved one.
     */
    public function getCurrentLocaleTranslateByFieldKey(string $key, ?string $lang = null): Translation
    {
        $lang ??= $this->getLocale();

        $translation = $this->exists
            ? Translation::query()
                ->where('translatable_id', $this->getKey())
                ->where('translatable_type', $this->translatableType())
                ->where('lang', $lang)
                ->where('content_key', $key)
                ->first()
            : null;

        if ($translation === null) {
            $translation = new Translation;
            $translation->translatable_id = $this->translationOwnerKey();
            $translation->translatable_type = $this->translatableType();
            $translation->lang = $lang;
            $translation->content_key = $key;
        }

        $translation->searchable = $this->isTranslateSearchableAttribute($key) ? '1' : '0';

        return $translation;
    }

    public function getCurrentLocaleTranslateContentByFieldKey(string $key): string
    {
        return $this->getCurrentLocaleTranslateByFieldKey($key)->content ?? '';
    }

    /**
     * All known translations of an attribute, including empty ones.
     *
     * @return array<string, string|null>
     */
    public function getAllTranslateContentByFieldKey(string $key): array
    {
        $this->loadTranslationValues($key);

        return $this->translationValues[$key] ?? [];
    }

    /**
     * Non-empty translations of one attribute (locale => value), or of all
     * translatable attributes (attribute => locale => value) when no key is given.
     *
     * @return ($key is null ? array<string, array<string, string>> : array<string, string>)
     */
    public function getTranslations(?string $key = null): array
    {
        if ($key === null) {
            $result = [];
            foreach ($this->getTranslatableAttributes() as $attribute) {
                $result[$attribute] = $this->getTranslations($attribute);
            }

            return $result;
        }

        $this->guardAgainstNonTranslatableAttribute($key);

        $translations = $this->getAllTranslateContentByFieldKey($key);
        $locale = $this->getLocale();

        if (! array_key_exists($locale, $translations) && array_key_exists($key, $this->attributes)) {
            $translations[$locale] = $this->normalizeTranslationValue($this->attributes[$key]);
        }

        return array_filter(
            $translations,
            static fn (?string $value): bool => $value !== null && $value !== '',
        );
    }

    public function setTranslation(string $key, string $locale, mixed $value): static
    {
        $this->guardAgainstNonTranslatableAttribute($key);

        $oldValue = $this->getTranslations($key)[$locale] ?? '';

        if ($this->hasSetMutator($key)) {
            $hadColumnValue = array_key_exists($key, $this->attributes);
            $columnValue = $this->attributes[$key] ?? null;

            $method = 'set' . Str::studly($key) . 'Attribute';
            $this->{$method}($value, $locale);
            $value = $this->attributes[$key] ?? null;

            // The mutator always writes the column; only keep that for the current locale.
            if ($hadColumnValue) {
                $this->attributes[$key] = $columnValue;
            } else {
                unset($this->attributes[$key]);
            }
        }

        $value = $this->normalizeTranslationValue($value);

        if ($locale === $this->getLocale()) {
            $this->attributes[$key] = $value;
        }

        $this->pushNewTranslation($key, $this->isTranslateSearchableAttribute($key), $value, $locale);

        if ($oldValue !== ($value ?? '')) {
            event(new TranslationHasBeenSet($this, $key, $locale, $oldValue, $value));
        }

        return $this;
    }

    /**
     * @param  array<string, mixed>  $translations
     */
    public function setTranslations(string $key, array $translations): static
    {
        $this->guardAgainstNonTranslatableAttribute($key);

        foreach ($translations as $locale => $translation) {
            $this->setTranslation($key, (string) $locale, $translation);
        }

        return $this;
    }

    /**
     * Write the queued translations to the database.
     */
    public function updateStackTranslation(): void
    {
        if (! $this->exists || $this->pendingTranslations === []) {
            return;
        }

        foreach ($this->pendingTranslations as $key => $translations) {
            foreach ($translations as $locale => $content) {
                $translation = $this->getCurrentLocaleTranslateByFieldKey($key, $locale);
                $translation->translatable_id = $this->translationOwnerKey();
                $translation->content = $content;
                $translation->save();
            }

            $this->forgetTranslationCache($key);
        }

        $this->pendingTranslations = [];
        $this->unsetRelation('translation_relation');
    }

    public function forgetTranslation(string $key, string $locale): static
    {
        $this->guardAgainstNonTranslatableAttribute($key);
        $this->loadTranslationValues($key);

        if ($this->exists) {
            Translation::query()
                ->where('translatable_id', $this->getKey())
                ->where('translatable_type', $this->translatableType())
                ->where('lang', $locale)
                ->where('content_key', $key)
                ->delete();

            $this->forgetTranslationCache($key, $locale);
            $this->unsetRelation('translation_relation');
        }

        unset($this->translationValues[$key][$locale], $this->pendingTranslations[$key][$locale]);

        if ($locale === $this->getLocale() && array_key_exists($key, $this->attributes)) {
            $this->attributes[$key] = null;
        }

        return $this;
    }

    public function forgetAllTranslations(string $locale): static
    {
        foreach ($this->getTranslatableAttributes() as $attribute) {
            $this->forgetTranslation($attribute, $locale);
        }

        return $this;
    }

    /**
     * @return list<string>
     */
    public function getTranslatedLocales(string $key): array
    {
        return array_keys($this->getTranslations($key));
    }

    public function isTranslatableAttribute(string $key): bool
    {
        return in_array($key, $this->getTranslatableAttributes(), true);
    }

    public function isTranslateSearchableAttribute(string $key): bool
    {
        return in_array($key, $this->getTranslateSearchableAttributes(), true);
    }

    public function hasTranslation(string $key, ?string $locale = null): bool
    {
        $locale ??= $this->getLocale();

        return isset($this->getTranslations($key)[$locale]);
    }

    /**
     * @return list<string>
     */
    public function getTranslatableAttributes(): array
    {
        return $this->stringListProperty('translatable');
    }

    /**
     * @return list<string>
     */
    public function getTranslateSearchableAttributes(): array
    {
        return $this->stringListProperty('translate_searchable');
    }

    /**
     * @return array<string, array<string, string>>
     */
    public function getTranslationsAttribute(): array
    {
        return $this->getTranslations();
    }

    /**
     * @return array<string, mixed>
     */
    public function attributesToArray(): array
    {
        $attributes = parent::attributesToArray();

        foreach (array_keys($attributes) as $key) {
            if (! $this->isTranslatableAttribute($key)) {
                continue;
            }

            $attributes[$key] = HasTranslationsConfig::$modifyToArrayAttributes
                ? $this->getTranslations($key)
                : $this->getTranslation($key, $this->getLocale());
        }

        return $attributes;
    }

    /**
     * Save the model, then write its queued translations.
     *
     * @param  array{touch?: bool|null}  $options
     */
    public function save(array $options = []): bool
    {
        $saved = parent::save($options);

        if ($saved) {
            $this->updateStackTranslation();
        }

        return $saved;
    }

    /**
     * Reload the model and drop translations kept in memory.
     */
    public function refresh(): static
    {
        parent::refresh();

        $this->translationValues = [];
        $this->pendingTranslations = [];

        return $this;
    }

    protected function guardAgainstNonTranslatableAttribute(string $key): void
    {
        if (! $this->isTranslatableAttribute($key)) {
            throw AttributeIsNotTranslatable::make($key, $this);
        }
    }

    protected function normalizeLocale(string $key, string $locale, bool $useFallbackLocale): string
    {
        if (in_array($locale, $this->getTranslatedLocales($key), true)) {
            return $locale;
        }

        if (! $useFallbackLocale) {
            return $locale;
        }

        $fallbackLocale = Config::get('app.fallback_locale');

        return is_string($fallbackLocale) && $fallbackLocale !== '' ? $fallbackLocale : $locale;
    }

    protected function getLocale(): string
    {
        $locale = Config::get('app.locale');

        return is_string($locale) && $locale !== '' ? $locale : HasTranslationsConfig::$defaultLocale;
    }

    protected function normalizeTranslationValue(mixed $value): ?string
    {
        return match (true) {
            $value === null => null,
            is_string($value) => $value,
            is_bool($value) => $value ? '1' : '0',
            is_int($value), is_float($value), $value instanceof \Stringable => (string) $value,
            default => json_encode($value, JSON_THROW_ON_ERROR),
        };
    }

    /**
     * Load the stored translations of an attribute into memory, once per instance.
     */
    protected function loadTranslationValues(string $key): void
    {
        if (array_key_exists($key, $this->translationValues)) {
            return;
        }

        $this->translationValues[$key] = $this->exists ? $this->fetchStoredTranslations($key) : [];
    }

    /**
     * @return array<string, string|null>
     */
    protected function fetchStoredTranslations(string $key): array
    {
        if ($this->relationLoaded('translation_relation') && $this->getMorphClass() === $this->translatableType()) {
            return $this->mapTranslations(
                $this->translation_relation->where('content_key', $key)->sortBy('id')
            );
        }

        $query = fn (): array => $this->mapTranslations(
            Translation::query()
                ->where('translatable_id', $this->getKey())
                ->where('translatable_type', $this->translatableType())
                ->where('content_key', $key)
                ->orderBy('id')
                ->get()
        );

        if (HasTranslationsConfig::$disableCache) {
            return $query();
        }

        /** @var array<string, string|null> */
        return Cache::rememberForever($this->translationCacheKey($key), $query);
    }

    /**
     * @param  iterable<Translation>  $translations
     * @return array<string, string|null>
     */
    protected function mapTranslations(iterable $translations): array
    {
        $result = [];
        foreach ($translations as $translation) {
            $result[$translation->lang] = $translation->content;
        }

        return $result;
    }

    protected function translationCacheKey(string $key): string
    {
        return Translation::getCacheKeyFromValue($this->translationOwnerKey(), $this->translatableType(), $key);
    }

    protected function forgetTranslationCache(string $key, ?string $locale = null): void
    {
        Cache::forget($this->translationCacheKey($key));

        if ($locale !== null) {
            Cache::forget(Translation::getCacheKeyByOneLanguageFromValue(
                $this->translationOwnerKey(),
                $this->translatableType(),
                $locale,
                $key,
            ));
        }
    }

    /**
     * Read a list-of-strings property declared on the model (e.g. `$translatable`).
     *
     * Read through get_object_vars() so a model that doesn't declare it falls
     * back to an empty list instead of Eloquent's attribute lookup.
     *
     * @return list<string>
     */
    protected function stringListProperty(string $name): array
    {
        $value = get_object_vars($this)[$name] ?? null;

        return is_array($value) ? array_values(array_filter($value, 'is_string')) : [];
    }

    /**
     * Value stored in `translatable_type`; kept as the trait-using class for
     * compatibility with rows written by earlier versions.
     */
    protected function translatableType(): string
    {
        return self::class;
    }

    protected function translationOwnerKey(): int|string
    {
        $key = $this->getKey();

        return is_int($key) || is_string($key) ? $key : '';
    }
}
