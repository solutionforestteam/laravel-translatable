<?php

declare(strict_types=1);

namespace SolutionForest\Translatable\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;
use SolutionForest\Translatable\HasTranslationsConfig;
use SolutionForest\Translatable\SFTranslationServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        HasTranslationsConfig::$modifyToArrayAttributes = false;
        HasTranslationsConfig::$disableCache = false;

        Schema::create('test_models', function (Blueprint $table): void {
            $table->increments('id');
            $table->text('name')->nullable();
            $table->text('other_field')->nullable();
        });
    }

    protected function getPackageProviders($app): array
    {
        return [SFTranslationServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('cache.default', 'array');
        $app['config']->set('app.locale', 'en');
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../src/database/migrations');
    }
}
