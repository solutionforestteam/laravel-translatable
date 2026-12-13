<?php

declare(strict_types=1);

use SolutionForest\Translatable\Exceptions\AttributeIsNotTranslatable;
use SolutionForest\Translatable\Tests\Fixtures\TestModel;

beforeEach(function (): void {
    $this->testModel = new TestModel;
});

it('will return fallback locale translation when getting an unknown locale', function (): void {
    config()->set('app.fallback_locale', 'en');

    $this->testModel->setTranslation('name', 'en', 'testValue_en');
    $this->testModel->save();

    expect($this->testModel->getTranslation('name', 'fr'))->toBe('testValue_en');
});

it('provides a flag to not return fallback locale translation when getting an unknown locale', function (): void {
    config()->set('app.fallback_locale', 'en');

    $this->testModel->setTranslation('name', 'en', 'testValue_en');
    $this->testModel->save();

    expect($this->testModel->getTranslation('name', 'fr', false))->toBe('');
});

it('will return fallback locale translation when getting an unknown locale and fallback is true', function (): void {
    config()->set('app.fallback_locale', 'en');

    $this->testModel->setTranslation('name', 'en', 'testValue_en');
    $this->testModel->save();

    expect($this->testModel->getTranslationWithFallback('name', 'fr'))->toBe('testValue_en');
});

it('will return an empty string when getting an unknown locale and fallback is not set', function (): void {
    config()->set('app.fallback_locale', '');

    $this->testModel->setTranslation('name', 'en', 'testValue_en');
    $this->testModel->save();

    expect($this->testModel->getTranslationWithoutFallback('name', 'fr'))->toBe('');
});

it('will return an empty string when getting an unknown locale and fallback is empty', function (): void {
    config()->set('app.fallback_locale', '');

    $this->testModel->setTranslation('name', 'en', 'testValue_en');
    $this->testModel->save();

    expect($this->testModel->getTranslation('name', 'fr'))->toBe('');
});

it('can save a translated attribute', function (): void {
    $this->testModel->setTranslation('name', 'en', 'testValue_en');
    $this->testModel->save();

    expect($this->testModel->name)->toBe('testValue_en');
});

it('can set translated values when creating a model', function (): void {
    $model = TestModel::create([
        'name' => ['en' => 'testValue_en'],
    ]);

    expect($model->name)->toBe('testValue_en');
});

it('can save multiple translations', function (): void {
    $this->testModel->setTranslation('name', 'en', 'testValue_en');
    $this->testModel->setTranslation('name', 'fr', 'testValue_fr');
    $this->testModel->save();

    expect($this->testModel->name)->toBe('testValue_en')
        ->and($this->testModel->getTranslation('name', 'fr'))->toBe('testValue_fr');
});

it('will return the value of the current locale when using the property', function (): void {
    $this->testModel->setTranslation('name', 'en', 'testValue');
    $this->testModel->setTranslation('name', 'fr', 'testValue_fr');
    $this->testModel->save();

    app()->setLocale('fr');

    expect($this->testModel->name)->toBe('testValue_fr');
});

it('can get all translations in one go', function (): void {
    $this->testModel->setTranslation('name', 'en', 'testValue_en');
    $this->testModel->setTranslation('name', 'fr', 'testValue_fr');
    $this->testModel->save();

    expect($this->testModel->getTranslations('name'))->toBe([
        'en' => 'testValue_en',
        'fr' => 'testValue_fr',
    ]);
});

it('can get all translations for all translatable attributes in one go', function (): void {
    $this->testModel->setTranslation('name', 'en', 'testValue_en');
    $this->testModel->setTranslation('name', 'fr', 'testValue_fr');

    $this->testModel->setTranslation('other_field', 'en', 'testValue_en');
    $this->testModel->setTranslation('other_field', 'fr', 'testValue_fr');
    $this->testModel->save();

    expect($this->testModel->getTranslations())->toBe([
        'name' => [
            'en' => 'testValue_en',
            'fr' => 'testValue_fr',
        ],
        'other_field' => [
            'en' => 'testValue_en',
            'fr' => 'testValue_fr',
        ],
    ]);
});

it('can get the locales which have a translation', function (): void {
    $this->testModel->setTranslation('name', 'en', 'testValue_en');
    $this->testModel->setTranslation('name', 'fr', 'testValue_fr');
    $this->testModel->save();

    expect($this->testModel->getTranslatedLocales('name'))->toBe(['en', 'fr']);
});

it('can forget a translation', function (): void {
    $this->testModel->setTranslation('name', 'en', 'testValue_en');
    $this->testModel->setTranslation('name', 'fr', 'testValue_fr');
    $this->testModel->save();

    expect($this->testModel->getTranslations('name'))->toBe([
        'en' => 'testValue_en',
        'fr' => 'testValue_fr',
    ]);

    $this->testModel->forgetTranslation('name', 'en');

    expect($this->testModel->getTranslations('name'))->toBe([
        'fr' => 'testValue_fr',
    ]);
});

it('can forget all translations', function (): void {
    $this->testModel->setTranslation('name', 'en', 'testValue_en');
    $this->testModel->setTranslation('name', 'fr', 'testValue_fr');

    $this->testModel->setTranslation('other_field', 'en', 'testValue_en');
    $this->testModel->setTranslation('other_field', 'fr', 'testValue_fr');
    $this->testModel->save();

    expect($this->testModel->getTranslations('name'))->toBe([
        'en' => 'testValue_en',
        'fr' => 'testValue_fr',
    ])->and($this->testModel->getTranslations('other_field'))->toBe([
        'en' => 'testValue_en',
        'fr' => 'testValue_fr',
    ]);

    $this->testModel->forgetAllTranslations('en');

    expect($this->testModel->getTranslations('name'))->toBe([
        'fr' => 'testValue_fr',
    ])->and($this->testModel->getTranslations('other_field'))->toBe([
        'fr' => 'testValue_fr',
    ]);
});

it('will throw an exception when trying to translate an untranslatable attribute', function (): void {
    $this->testModel->setTranslation('untranslated', 'en', 'value');
})->throws(AttributeIsNotTranslatable::class);

it('is compatible with accessors on non translatable attributes', function (): void {
    $testModel = new class extends TestModel
    {
        public function getOtherFieldAttribute(): string
        {
            return 'accessorName';
        }
    };

    expect((new $testModel)->otherField)->toBe('accessorName');
});

it('can use accessors on translated attributes', function (): void {
    $testModel = new class extends TestModel
    {
        public function getNameAttribute(string $value): string
        {
            return "I just accessed {$value}";
        }
    };

    $testModel->setTranslation('name', 'en', 'testValue_en');

    expect($testModel->name)->toBe('I just accessed testValue_en');
});

it('can use mutators on translated attributes', function (): void {
    $testModel = new class extends TestModel
    {
        public function setNameAttribute(string $value): void
        {
            $this->attributes['name'] = "I just mutated {$value}";
        }
    };

    $testModel->setTranslation('name', 'en', 'testValue_en');

    expect($testModel->name)->toBe('I just mutated testValue_en');
});

it('can set translations for default language', function (): void {
    $model = TestModel::create([
        'name' => [
            'en' => 'testValue_en',
            'fr' => 'testValue_fr',
        ],
    ]);

    app()->setLocale('en');

    $model->name = 'updated_en';
    expect($model->name)->toBe('updated_en')
        ->and($model->getTranslation('name', 'fr'))->toBe('testValue_fr');

    app()->setLocale('fr');
    $model->name = 'updated_fr';
    expect($model->name)->toBe('updated_fr')
        ->and($model->getTranslation('name', 'en'))->toBe('updated_en');
});

it('can set multiple translations at once', function (): void {
    $translations = ['nl' => 'hallo', 'en' => 'hello', 'kh' => 'សួរស្តី'];

    $this->testModel->setTranslations('name', $translations);
    $this->testModel->save();

    expect($this->testModel->getTranslations('name'))->toEqual($translations);
});

it('can check if an attribute is translatable', function (): void {
    expect($this->testModel->isTranslatableAttribute('name'))->toBeTrue()
        ->and($this->testModel->isTranslatableAttribute('other'))->toBeFalse();
});

it('can check if an attribute has translation', function (): void {
    $this->testModel->setTranslation('name', 'en', 'testValue_en');
    $this->testModel->setTranslation('name', 'nl', null);
    $this->testModel->save();

    expect($this->testModel->hasTranslation('name', 'en'))->toBeTrue()
        ->and($this->testModel->hasTranslation('name', 'pt'))->toBeFalse();
});

it('can correctly set a field when a mutator is defined', function (): void {
    $testModel = new class extends TestModel
    {
        public function setNameAttribute(string $value): void
        {
            $this->attributes['name'] = "I just mutated {$value}";
        }
    };

    $testModel->name = 'hello';

    expect($testModel->getTranslations('name'))->toEqual(['en' => 'I just mutated hello']);
});

it('can set multiple translations when a mutator is defined', function (): void {
    $testModel = new class extends TestModel
    {
        public function setNameAttribute(string $value): void
        {
            $this->attributes['name'] = "I just mutated {$value}";
        }
    };

    $testModel->setTranslations('name', [
        'nl' => 'hallo',
        'en' => 'hello',
        'kh' => 'សួរស្តី',
    ]);

    $testModel->save();

    expect($testModel->getTranslations('name'))->toEqual([
        'nl' => 'I just mutated hallo',
        'en' => 'I just mutated hello',
        'kh' => 'I just mutated សួរស្តី',
    ]);
});

it('can translate a field based on the translations of another one', function (): void {
    $testModel = new class extends TestModel
    {
        public function setOtherFieldAttribute(string $value, string $locale = 'en'): void
        {
            $name = $this->getTranslation('name', $locale);
            $this->attributes['other_field'] = $value . ' ' . (is_string($name) ? $name : '');
        }
    };

    $testModel->setTranslations('name', [
        'nl' => 'wereld',
        'en' => 'world',
    ]);

    $testModel->setTranslations('other_field', [
        'nl' => 'hallo',
        'en' => 'hello',
    ]);

    $testModel->save();

    expect($testModel->getTranslations('other_field'))->toEqual([
        'nl' => 'hallo wereld',
        'en' => 'hello world',
    ]);
});

it('handles null values from the database', function (): void {
    // Translatable columns hold plain text in this package (not JSON as in
    // spatie/laravel-translatable), so a NULL column is the "no value" case.
    $testModel = new class extends TestModel
    {
        /**
         * @param  array<string, mixed>  $attributes
         */
        public function setAttributesExternally(array $attributes): void
        {
            $this->attributes = $attributes;
        }
    };

    $testModel->setAttributesExternally(['name' => null, 'other_field' => null]);

    expect($testModel->name)->toBe('')
        ->and($testModel->other_field)->toBe('');
});

it('can get all translations', function (): void {
    $translations = ['nl' => 'hallo', 'en' => 'hello'];

    $this->testModel->setTranslations('name', $translations);
    $this->testModel->save();

    expect($this->testModel->translations)->toEqual([
        'name' => ['nl' => 'hallo', 'en' => 'hello'],
        'other_field' => [],
    ]);
});

it('will return fallback locale translation when getting an empty translation from the locale', function (): void {
    config()->set('app.fallback_locale', 'en');

    $this->testModel->setTranslation('name', 'en', 'testValue_en');
    $this->testModel->setTranslation('name', 'nl', null);
    $this->testModel->save();

    expect($this->testModel->getTranslation('name', 'nl'))->toBe('testValue_en');
});

it('will return correct translation value if value is set to zero', function (): void {
    $this->testModel->setTranslation('name', 'nl', '0');
    $this->testModel->save();

    expect($this->testModel->getTranslation('name', 'nl'))->toBe('0');
});

it('will not return fallback value if value is set to zero', function (): void {
    config()->set('app.fallback_locale', 'en');

    $this->testModel->setTranslation('name', 'en', '1');
    $this->testModel->setTranslation('name', 'nl', '0');
    $this->testModel->save();

    expect($this->testModel->getTranslation('name', 'nl'))->toBe('0');
});

it('will not remove zero value of other locale in database', function (): void {
    config()->set('app.fallback_locale', 'en');

    $this->testModel->setTranslation('name', 'nl', '0');
    $this->testModel->setTranslation('name', 'en', '1');
    $this->testModel->save();

    expect($this->testModel->getTranslation('name', 'nl'))->toBe('0');
});
