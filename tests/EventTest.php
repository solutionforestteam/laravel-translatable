<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use SolutionForest\Translatable\Events\TranslationHasBeenSet;
use SolutionForest\Translatable\Tests\Fixtures\TestModel;

it('will fire an event when a translation has been set', function (): void {
    Event::fake([TranslationHasBeenSet::class]);

    $model = new TestModel;
    $model->setTranslation('name', 'en', 'testValue_en');

    Event::assertDispatched(
        TranslationHasBeenSet::class,
        fn (TranslationHasBeenSet $event): bool => $event->model === $model
            && $event->key === 'name'
            && $event->locale === 'en'
            && $event->oldValue === ''
            && $event->newValue === 'testValue_en',
    );
});

it('passes the previous value when a translation changes', function (): void {
    $model = TestModel::create(['name' => ['en' => 'first']]);

    Event::fake([TranslationHasBeenSet::class]);
    $model->setTranslation('name', 'en', 'second');

    Event::assertDispatched(
        TranslationHasBeenSet::class,
        fn (TranslationHasBeenSet $event): bool => $event->oldValue === 'first' && $event->newValue === 'second',
    );
});

it('does not fire an event when the value is unchanged', function (): void {
    $model = TestModel::create(['name' => ['en' => 'same']]);

    Event::fake([TranslationHasBeenSet::class]);
    $model->setTranslation('name', 'en', 'same');

    Event::assertNotDispatched(TranslationHasBeenSet::class);
});
