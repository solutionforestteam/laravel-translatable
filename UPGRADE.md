# Upgrade guide

## From 6.x to 7.0

### Requirements

- PHP 8.2 or newer (8.3 or newer for Laravel 13)
- Laravel 12 or 13

### Clear the cache after deploying

Earlier versions could cache an incomplete set of translations. Run
`php artisan cache:clear` (or forget the `translation_*` keys) once after upgrading.

### Translations are written when the model is saved

In 6.x, `setTranslation()` on a model that already existed wrote the row to
`sf_translations` straight away. In 7.0 the translation is kept on the model and
written by `save()`, the same as for new models and as the README always
described. If you call `setTranslation()` / `setTranslations()` on an existing
model, call `save()` afterwards.

`forgetTranslation()` still deletes the row immediately. When it forgets the
current locale it also clears the model's column value (save the model to persist that).

### Native types

Public methods of `HasTranslations`, `HasTranslationsConfig`, `Translation` and
`TranslationHasBeenSet` now have native parameter and return types. If you override
any of them in your models, update the signatures. Notable changes:

- `getTranslation()`, `translate()`, `getTranslationWithFallback()` and
  `getTranslationWithoutFallback()` return `mixed` (an accessor can return any type).
- `translate($key)` without a locale now uses the current locale.
- `setTranslation()`, `setTranslations()`, `forgetTranslation()` and
  `forgetAllTranslations()` return `static`.
- `getTranslations()` drops empty (`null` / `''`) values; `'0'` is kept.
- `HasTranslationsConfig` setters take `bool` / `string`.
- `TranslationHasBeenSet` uses promoted, typed properties; `$oldValue` and
  `$newValue` are `?string`.

### Removed

- The public `$newTranslations` property. Pending translations are internal now;
  `pushNewTranslation()` and `updateStackTranslation()` still exist.
- The `fromJson()` override on the trait (Eloquent's own implementation is used).
- The `SimplePackage` facade alias and `SFTranslationServiceFacade` class. The
  facade accessor was never bound, so it could not have been used.
- The `spatie/laravel-package-tools` dependency (it was not used).

### Migration

The migration is now an anonymous class. Its file name is unchanged, so Laravel
won't run it again on databases that already have it.
