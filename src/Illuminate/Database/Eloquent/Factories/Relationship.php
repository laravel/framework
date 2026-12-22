<?php

namespace Illuminate\Database\Eloquent\Factories;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOneOrMany;
use Illuminate\Database\Eloquent\Relations\MorphOneOrMany;

class Relationship
{
    /**
     * The related factory instance.
     *
     * @var \Illuminate\Database\Eloquent\Factories\Factory
     */
    protected $factory;

    /**
     * Create a new child relationship instance.
     *
     * @param  string  $relationship  The relationship name.
     */
    public function __construct(
        Factory $factory,
        protected $relationship,
    ) {
        $this->factory = $factory;
    }

    /**
     * Create the child relationship for the given parent model.
     *
     * @return void
     */
    public function createFor(Model $parent)
    {
        $relationship = $parent->{$this->relationship}();

        if ($relationship instanceof MorphOneOrMany) {
            $this->factoryFor($relationship, $parent)->state([
                $relationship->getMorphType() => $relationship->getMorphClass(),
                $relationship->getForeignKeyName() => $relationship->getParentKey(),
            ])->prependState($relationship->getQuery()->pendingAttributes)->create([], $parent);
        } elseif ($relationship instanceof HasOneOrMany) {
            $this->factoryFor($relationship, $parent)->state([
                $relationship->getForeignKeyName() => $relationship->getParentKey(),
            ])->prependState($relationship->getQuery()->pendingAttributes)->create([], $parent);
        } elseif ($relationship instanceof BelongsToMany) {
            $relationship->attach(
                $this->factory->prependState($relationship->getQuery()->pendingAttributes)->create([], $parent)
            );
        }
    }

    /**
     * Get the related factory, linking each model back to the parent when the relationship defines an inverse.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    protected function factoryFor(HasOneOrMany $relationship, Model $parent)
    {
        if (! $inverse = $relationship->getInverseRelationship()) {
            return $this->factory;
        }

        return $this->factory
            ->prependAfterMaking(fn (Model $model) => $model->setRelation($inverse, $parent))
            ->afterMaking(function (Model $model) use ($relationship, $parent, $inverse): void {
                $belongsToParent = $model->getAttribute($relationship->getForeignKeyName()) == $relationship->getParentKey()
                    && (! $relationship instanceof MorphOneOrMany || $model->getAttribute($relationship->getMorphType()) === $relationship->getMorphClass());

                if (! $belongsToParent && $model->relationLoaded($inverse) && $model->getRelation($inverse) === $parent) {
                    $model->unsetRelation($inverse);
                }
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

        $relationship->factory = $this->factory->recycle($recycle);

        return $relationship;
    }
}
