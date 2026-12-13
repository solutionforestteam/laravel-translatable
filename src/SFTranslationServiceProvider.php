<?php

declare(strict_types=1);

namespace SolutionForest\Translatable;

use Illuminate\Support\ServiceProvider;

class SFTranslationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/database/migrations');
    }
}
