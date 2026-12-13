<?php

declare(strict_types=1);

namespace SolutionForest\Translatable\Exceptions;

use Exception;
use Illuminate\Database\Eloquent\Model;

class AttributeIsNotTranslatable extends Exception
{
    public static function make(string $key, Model $model): self
    {
        $attributes = method_exists($model, 'getTranslatableAttributes')
            ? $model->getTranslatableAttributes()
            : [];

        $translatableAttributes = implode(', ', is_array($attributes) ? array_filter($attributes, 'is_string') : []);

        return new self("Cannot translate attribute `{$key}` as it's not one of the translatable attributes: `{$translatableAttributes}`");
    }
}
