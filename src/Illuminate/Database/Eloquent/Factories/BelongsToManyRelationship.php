<?php

namespace Illuminate\Database\Eloquent\Factories;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

use function call_user_func;
use function is_callable;

class BelongsToManyRelationship
{
    /**
     * Create a new attached relationship definition.
     *
     * @param  \Illuminate\Database\Eloquent\Factories\Factory|\Illuminate\Support\Collection|\Illuminate\Database\Eloquent\Model|array  $factory  The related factory instance.
     * @param  callable|array  $pivot  The pivot attributes / attribute resolver.
     * @param  string  $relationship  The relationship name.
     */
    public function __construct(
        protected $factory,
        protected $pivot,
        protected $relationship,
    ) {
    }

    /**
     * Create the attached relationship for the given model.
     *
     * @return void
     */
    public function createFor(Model $model)
    {
        $factoryInstance = $this->factory instanceof Factory;

        if ($factoryInstance) {
            $relationship = $model->{$this->relationship}();
        }

        Collection::wrap($factoryInstance ? $this->factory->prependState($relationship->getQuery()->pendingAttributes)->create([], $model) : $this->factory)->each(function ($attachable) use ($model): void {
            $model->{$this->relationship}()->attach(
                $attachable,
                is_callable($this->pivot) ? call_user_func($this->pivot, $model) : $this->pivot
            );
        });
    }

    /**
     * Specify the model instances to always use when creating relationships.
     *
     * @param  \Illuminate\Support\Collection  $recycle
     * @return static
     */
    public function recycle($recycle)
    {
        $relationship = clone $this;

        if ($this->factory instanceof Factory) {
            $relationship->factory = $this->factory->recycle($recycle);
        }

        return $relationship;
    }
}
