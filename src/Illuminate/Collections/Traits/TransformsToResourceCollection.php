<?php

namespace Illuminate\Support\Traits;

use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Attributes\UseResourceCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\ResourceCollection;
use LogicException;
use ReflectionClass;

use function array_key_exists;
use function is_object;
use function is_string;
use function sprintf;

trait TransformsToResourceCollection
{
    /**
     * @var array<class-string, class-string<*>|null>
     */
    protected static array $resolvedResourceClasses = [];

    /**
     * @var array<class-string, class-string<*>|null>
     */
    protected static array $resolvedResourceCollectionClasses = [];

    /**
     * Create a new resource collection instance for the given resource.
     *
     * @param  class-string<\Illuminate\Http\Resources\Json\JsonResource>|null  $resourceClass
     *
     * @throws \Throwable
     */
    public function toResourceCollection(?string $resourceClass = null): ResourceCollection
    {
        if ($resourceClass === null) {
            return $this->guessResourceCollection();
        }

        return $resourceClass::collection($this);
    }

    /**
     * Guess the resource collection for the items.
     *
     * @throws \Throwable
     */
    protected function guessResourceCollection(): ResourceCollection
    {
        if ($this->isEmpty()) {
            return new ResourceCollection($this);
        }

        $model = $this->first();

        if (! is_object($model)) {
            throw new LogicException('Resource collection guesser expects the collection to contain objects.');
        }

        /** @var class-string<Model> $className */
        $className = $model::class;

        if (! method_exists($className, 'guessResourceName')) {
            throw new LogicException(sprintf('Expected class %s to implement guessResourceName method. Make sure the model uses the TransformsToResource trait.', $className));
        }

        if ($resourceCollection = $this->newResourceCollectionFromAttributes($className)) {
            return $resourceCollection;
        }

        $resourceClasses = $className::guessResourceName();

        foreach ($resourceClasses as $resourceClass) {
            $resourceCollection = $resourceClass.'Collection';

            if (is_string($resourceCollection) && class_exists($resourceCollection)) {
                return new $resourceCollection($this);
            }
        }

        foreach ($resourceClasses as $resourceClass) {
            if (is_string($resourceClass) && class_exists($resourceClass)) {
                return $resourceClass::collection($this);
            }
        }

        foreach (class_parents($className) as $parentClass) {
            if ($resourceCollection = $this->newResourceCollectionFromAttributes($parentClass)) {
                return $resourceCollection;
            }
        }

        throw new LogicException(sprintf('Failed to find resource class for model [%s].', $className));
    }

    /**
     * Create a new resource collection from the attributes declared on the given class.
     *
     * @param  class-string  $class
     */
    protected function newResourceCollectionFromAttributes(string $class): ?ResourceCollection
    {
        $useResourceCollection = $this->resolveResourceCollectionFromAttribute($class);

        if ($useResourceCollection !== null && class_exists($useResourceCollection)) {
            return new $useResourceCollection($this);
        }

        $useResource = $this->resolveResourceFromAttribute($class);

        if ($useResource !== null && class_exists($useResource)) {
            return $useResource::collection($this);
        }

        return null;
    }

    /**
     * Get the resource class from the class attribute.
     *
     * @param  class-string<\Illuminate\Http\Resources\Json\JsonResource>  $class
     * @return class-string<*>|null
     */
    protected function resolveResourceFromAttribute(string $class): ?string
    {
        if (! class_exists($class)) {
            return null;
        }

        if (array_key_exists($class, static::$resolvedResourceClasses)) {
            return static::$resolvedResourceClasses[$class];
        }

        $attributes = (new ReflectionClass($class))->getAttributes(UseResource::class);

        return static::$resolvedResourceClasses[$class] = $attributes !== []
            ? $attributes[0]->newInstance()->class
            : null;
    }

    /**
     * Get the resource collection class from the class attribute.
     *
     * @param  class-string<\Illuminate\Http\Resources\Json\ResourceCollection>  $class
     * @return class-string<*>|null
     */
    protected function resolveResourceCollectionFromAttribute(string $class): ?string
    {
        if (! class_exists($class)) {
            return null;
        }

        if (array_key_exists($class, static::$resolvedResourceCollectionClasses)) {
            return static::$resolvedResourceCollectionClasses[$class];
        }

        $attributes = (new ReflectionClass($class))->getAttributes(UseResourceCollection::class);

        return static::$resolvedResourceCollectionClasses[$class] = $attributes !== []
            ? $attributes[0]->newInstance()->class
            : null;
    }
}
