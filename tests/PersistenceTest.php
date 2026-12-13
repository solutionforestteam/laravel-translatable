<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use SolutionForest\Translatable\HasTranslationsConfig;
use SolutionForest\Translatable\Models\Translation;
use SolutionForest\Translatable\Tests\Fixtures\TestModel;

function translationRows(): array
{
    return Translation::query()
        ->orderBy('id')
        ->get(['translatable_id', 'translatable_type', 'lang', 'content_key', 'content', 'searchable'])
        ->map(fn (Translation $t): array => $t->only(['translatable_id', 'translatable_type', 'lang', 'content_key', 'content', 'searchable']))
        ->all();
}

it('stores one row per attribute and locale on save', function (): void {
    $model = new TestModel;
    $model->setTranslations('name', ['en' => 'hello', 'fr' => 'bonjour']);
    $model->setTranslation('other_field', 'en', 'other');

    expect(Translation::count())->toBe(0);

    $model->save();

    expect(translationRows())->toEqual([
        ['translatable_id' => $model->id, 'translatable_type' => TestModel::class, 'lang' => 'en', 'content_key' => 'name', 'content' => 'hello', 'searchable' => '1'],
        ['translatable_id' => $model->id, 'translatable_type' => TestModel::class, 'lang' => 'fr', 'content_key' => 'name', 'content' => 'bonjour', 'searchable' => '1'],
        ['translatable_id' => $model->id, 'translatable_type' => TestModel::class, 'lang' => 'en', 'content_key' => 'other_field', 'content' => 'other', 'searchable' => '0'],
    ])->and(DB::table('test_models')->value('name'))->toBe('hello');
});

it('reads translations back on a freshly loaded model', function (): void {
    $model = TestModel::create(['name' => ['en' => 'hello', 'fr' => 'bonjour']]);

    $loaded = TestModel::findOrFail($model->id);

    expect($loaded->getTranslations('name'))->toBe(['en' => 'hello', 'fr' => 'bonjour'])
        ->and($loaded->getTranslation('name', 'fr'))->toBe('bonjour');
});

it('updates existing rows instead of duplicating them', function (): void {
    $model = TestModel::create(['name' => ['en' => 'hello', 'fr' => 'bonjour']]);

    $loaded = TestModel::findOrFail($model->id);
    $loaded->setTranslation('name', 'fr', 'salut');
    $loaded->save();

    expect(Translation::count())->toBe(2)
        ->and(TestModel::findOrFail($model->id)->getTranslations('name'))->toBe(['en' => 'hello', 'fr' => 'salut']);
});

it('only persists translations of an existing model when it is saved', function (): void {
    $model = TestModel::create(['name' => ['en' => 'hello']]);

    $model->setTranslation('name', 'fr', 'bonjour');

    expect(TestModel::findOrFail($model->id)->getTranslations('name'))->toBe(['en' => 'hello']);

    $model->save();

    expect(TestModel::findOrFail($model->id)->getTranslations('name'))->toBe(['en' => 'hello', 'fr' => 'bonjour']);
});

it('does not serve stale cached translations to other instances after an update', function (): void {
    $model = TestModel::create(['name' => ['en' => 'hello']]);

    // Warm the cache through another instance.
    expect(TestModel::findOrFail($model->id)->getTranslations('name'))->toBe(['en' => 'hello']);

    $model->setTranslation('name', 'en', 'updated')->save();

    expect(TestModel::findOrFail($model->id)->getTranslations('name'))->toBe(['en' => 'updated']);
});

it('does not serve stale cached translations after a translation is forgotten', function (): void {
    $model = TestModel::create(['name' => ['en' => 'hello', 'fr' => 'bonjour']]);
    expect(TestModel::findOrFail($model->id)->getTranslations('name'))->toHaveKey('fr');

    $model->forgetTranslation('name', 'fr');

    expect(TestModel::findOrFail($model->id)->getTranslations('name'))->toBe(['en' => 'hello']);
});

it('reads from the database when the cache is disabled', function (): void {
    HasTranslationsConfig::setDisableCache(true);
    $model = TestModel::create(['name' => ['en' => 'hello']]);

    Translation::query()->update(['content' => 'changed elsewhere']);

    expect(TestModel::findOrFail($model->id)->name)->toBe('changed elsewhere');
});

it('uses an eager loaded translation relation', function (): void {
    $first = TestModel::create(['name' => ['en' => 'one', 'fr' => 'un']]);
    $second = TestModel::create(['name' => ['en' => 'two']]);
    HasTranslationsConfig::setDisableCache(true);

    $models = TestModel::with('translation_relation')->orderBy('id')->get();

    DB::enableQueryLog();
    $names = $models->map(fn (TestModel $m): array => $m->getTranslations('name'))->all();

    expect($names)->toBe([['en' => 'one', 'fr' => 'un'], ['en' => 'two']])
        ->and(DB::getQueryLog())->toBe([])
        ->and($first->id)->not->toBe($second->id);
});

it('keeps translations of different models apart', function (): void {
    $first = TestModel::create(['name' => ['en' => 'one']]);
    $second = TestModel::create(['name' => ['en' => 'two']]);

    expect(TestModel::findOrFail($first->id)->name)->toBe('one')
        ->and(TestModel::findOrFail($second->id)->name)->toBe('two');
});

it('falls back to the column value for models without translation rows', function (): void {
    DB::table('test_models')->insert(['name' => 'legacy']);

    $model = TestModel::firstOrFail();

    expect($model->name)->toBe('legacy')
        ->and($model->getTranslations('name'))->toBe(['en' => 'legacy']);
});

it('applies a set mutator only once', function (): void {
    $model = new class extends TestModel
    {
        public function setNameAttribute(string $value): void
        {
            $this->attributes['name'] = "mutated {$value}";
        }
    };

    $model->name = 'hello';
    $model->setTranslation('name', 'fr', 'bonjour');

    expect($model->getTranslations('name'))->toBe(['en' => 'mutated hello', 'fr' => 'mutated bonjour'])
        ->and($model->getAttributes()['name'])->toBe('mutated hello');
});

it('stores non string values as strings', function (): void {
    $model = TestModel::create(['name' => ['en' => 12, 'fr' => true]]);
    $model->setTranslation('other_field', 'en', ['a' => 1])->save();

    $loaded = TestModel::findOrFail($model->id);

    expect($loaded->getTranslations('name'))->toBe(['en' => '12', 'fr' => '1'])
        ->and($loaded->other_field)->toBe('{"a":1}');
});

it('serialises the current translation by default', function (): void {
    $model = TestModel::create(['name' => ['en' => 'hello', 'fr' => 'bonjour']]);

    app()->setLocale('fr');

    expect($model->toArray()['name'])->toBe('bonjour');
});

it('serialises all translations when configured to', function (): void {
    HasTranslationsConfig::setModifyToArrayAttributes(true);
    $model = TestModel::create(['name' => ['en' => 'hello', 'fr' => 'bonjour']]);

    expect($model->toArray()['name'])->toBe(['en' => 'hello', 'fr' => 'bonjour']);
});

it('translate() uses the current locale by default', function (): void {
    $model = TestModel::create(['name' => ['en' => 'hello', 'fr' => 'bonjour']]);

    app()->setLocale('fr');

    expect($model->translate('name'))->toBe('bonjour')
        ->and($model->translate('name', 'en'))->toBe('hello');
});

it('drops unsaved translations on refresh', function (): void {
    $model = TestModel::create(['name' => ['en' => 'hello']]);
    $model->setTranslation('name', 'fr', 'bonjour');

    $model->refresh();

    expect($model->getTranslations('name'))->toBe(['en' => 'hello']);
});

it('returns the stored translation row for an attribute', function (): void {
    $model = TestModel::create(['name' => ['en' => 'hello']]);

    expect($model->getCurrentLocaleTranslateByFieldKey('name')->exists)->toBeTrue()
        ->and($model->getCurrentLocaleTranslateContentByFieldKey('name'))->toBe('hello')
        ->and($model->getCurrentLocaleTranslateByFieldKey('name', 'de')->exists)->toBeFalse();
});
