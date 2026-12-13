<?php

declare(strict_types=1);

namespace SolutionForest\Translatable\Events;

use Illuminate\Database\Eloquent\Model;

class TranslationHasBeenSet
{
    public function __construct(
        public Model $model,
        public string $key,
        public string $locale,
        public ?string $oldValue,
        public ?string $newValue,
    ) {}
}
