<?php

namespace Illuminate\Database;

use RuntimeException;

use function is_object;

class ClassMorphViolationException extends RuntimeException
{
    /**
     * The name of the affected Eloquent model.
     *
     * @var string
     */
    public $model;

    /**
     * Create a new exception instance.
     *
     * @param  object|string  $model
     */
    public function __construct($model)
    {
        $class = is_object($model) ? $model::class : (string) $model;

        parent::__construct("No morph map defined for model [{$class}].");

        $this->model = $class;
    }
}
