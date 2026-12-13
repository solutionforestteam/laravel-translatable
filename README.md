# A trait to make Eloquent models translatable

[![Latest Version on Packagist](https://img.shields.io/packagist/v/solutionforest/laravel-translatable.svg?style=flat-square)](https://packagist.org/packages/solutionforest/laravel-translatable)
[![MIT Licensed](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE.md)
[![Total Downloads](https://img.shields.io/packagist/dt/solutionforest/laravel-translatable.svg?style=flat-square)](https://packagist.org/packages/solutionforest/laravel-translatable)

This package contains a trait to make Eloquent models translatable. 
Translations are stored in Database.
All translation will be cached by default Laravel Cache.

## This Library forked from [spatie/laravel-translatable](https://github.com/spatie/laravel-translatable) 
Technically, all methods are same. Use database as storage only.

Once the trait is installed on the model you can do these things:

```php
$newsItem = new NewsItem; // This is an Eloquent model
$newsItem
   ->setTranslation('name', 'en', 'Name in English')
   ->setTranslation('name', 'nl', 'Naam in het Nederlands')
   ->save();
   
$newsItem->name; // Returns 'Name in English' given that the current app locale is 'en'
$newsItem->getTranslation('name', 'nl'); // returns 'Naam in het Nederlands'

app()->setLocale('nl');

$newsItem->name; // Returns 'Naam in het Nederlands'
```

## Requirements

| Package version | Laravel      | PHP   |
|-----------------|--------------|-------|
| 7.x             | 12.x, 13.x   | 8.2+ (Laravel 13 needs 8.3+) |
| 6.x             | 9.x, 10.x    | 8.0+  |

Upgrading from 6.x? See [UPGRADE.md](UPGRADE.md).

## Installation

You can install the package via composer:

``` bash
composer require solutionforest/laravel-translatable
php artisan migrate
```

## Making a model translatable

The required steps to make a model translatable are:

- First, run `php artisan migrate` to create the `sf_translations` table.
- Next, you need to add the `SolutionForest\Translatable\HasTranslations`-trait.
- Next, you should create a public property `$translatable` which holds an array with all the names of attributes you wish to make translatable.

Here's an example of a prepared model:

``` php
use Illuminate\Database\Eloquent\Model;
use SolutionForest\Translatable\HasTranslations;

class NewsItem extends Model
{
    use HasTranslations;
    
    public $translatable = ['name'];
}
```

### Available methods

#### Getting a translation

The easiest way to get a translation for the current locale is to just get the property for the translated attribute.
For example (given that `name` is a translatable attribute):

```php
$newsItem->name;
```

You can also use this method:

```php
public function getTranslation(string $attributeName, string $locale) : string
```

This function has an alias named `translate`.

#### Getting all translations

You can get all translations by calling `getTranslations()` without an argument:

```php
$newsItem->getTranslations();
```

Or you can use the accessor

```php
$yourModel->translations
```

#### Setting a translation
The easiest way to set a translation for the current locale is to just set the property for a translatable attribute.
For example (given that `name` is a translatable attribute):

```php
$newsItem->name = 'New translation';
```

To set a translation for a specific locale you can use this method:

``` php
public function setTranslation(string $attributeName, string $locale, string $value)
```

Translations are kept on the model instance and written to the `sf_translations` table when you save the model, so don't forget to save it.

```php
$newsItem->setTranslation('name', 'en', 'Updated name in English');

$newsItem->save();
```

#### Validation

- if you want to validate an attribute for uniqueness before saving/updating the db, you might want to have a look at [laravel-unique-translation](https://github.com/codezero-be/laravel-unique-translation) which is made specifically for *laravel-translatable*.

#### Forgetting a translation

You can forget a translation for a specific field:
``` php
public function forgetTranslation(string $attributeName, string $locale)
```

You can forget all translations for a specific locale:
``` php
public function forgetAllTranslations(string $locale)
```

#### Getting all translations in one go

``` php
public function getTranslations(string $attributeName): array
```

#### Setting translations in one go

``` php
public function setTranslations(string $attributeName, array $translations)
```

Here's an example:

``` php
$translations = [
   'en' => 'Name in English',
   'nl' => 'Naam in het Nederlands'
];

$newsItem->setTranslations('name', $translations);
```

#### Avoiding N+1 queries

When you read translations from many models, eager load the translation rows:

```php
NewsItem::with('translation_relation')->get();
```

#### Configuration

```php
use SolutionForest\Translatable\HasTranslationsConfig;

HasTranslationsConfig::setDefaultLocale('en');           // used when app.locale is empty
HasTranslationsConfig::setModifyToArrayAttributes(true); // toArray() returns all translations
HasTranslationsConfig::setDisableCache(true);            // always read translations from the DB
```

### Events

#### TranslationHasBeenSet
Right after calling `setTranslation` the `SolutionForest\Translatable\Events\TranslationHasBeenSet`-event will be fired.

It has these properties:
```php
public Model $model;
public string $key;
public string $locale;
public ?string $oldValue;
public ?string $newValue;
```

### Creating models

You can immediately set translations when creating a model. Here's an example:
```php
NewsItem::create([
   'name' => [
      'en' => 'Name in English',
      'nl' => 'Naam in het Nederlands'
   ],
]);
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information what has changed recently.

## Testing

```bash
composer test     # Pest
composer analyse  # PHPStan, level 10
composer format   # Pint
```

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) for details.

## Security

If you discover any security related issues, please email alan@solutionforest.net instead of using the issue tracker.

## Credits

- [Freek Van der Herten](https://github.com/freekmurze)
- [Sebastian De Deyne](https://github.com/sebastiandedeyne)
- [All Contributors](../../contributors)

We got the idea to store translations as json in a column from [Mohamed Said](https://github.com/themsaid). Parts of the readme of [his multilingual package](https://github.com/themsaid/laravel-multilingual) were used in this readme.

## Support us

SolutionForest is a solution house based in Hong Kong.[on our website](https://solutionforest.net).

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
