<?php

declare(strict_types=1);

namespace SolutionForest\Translatable\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use SolutionForest\Translatable\HasTranslations;

/**
 * @property int $id
 * @property mixed $name
 * @property mixed $other_field
 */
class TestModel extends Model
{
    use HasTranslations;

    protected $table = 'test_models';

    protected $guarded = [];

    public $timestamps = false;

    /** @var list<string> */
    public array $translatable = ['name', 'other_field'];

    /** @var list<string> */
    public array $translate_searchable = ['name'];
}
