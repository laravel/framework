<?php

namespace Illuminate\Http\Resources\JsonApi;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use WeakMap;

use function array_key_exists;
use function is_null;
use function is_string;

class JsonApiRequest extends Request
{
    /**
     * Cached sparse fieldset.
     */
    protected ?array $cachedSparseFields = null;

    /**
     * Cached sparse included.
     */
    protected ?array $cachedSparseIncluded = null;

    /**
     * Cached resources of the related models.
     *
     * @var \WeakMap<\Illuminate\Database\Eloquent\Model, array<string, \Illuminate\Http\Resources\Json\JsonResource>>|null
     */
    protected ?WeakMap $cachedRelatedResources = null;

    /**
     * Get the request's included fields.
     */
    public function sparseFields(string $key): array
    {
        $this->cachedSparseFields ??= (new Collection($this->array('fields')))
            ->transform(fn ($fieldsets) => ! is_string($fieldsets) || empty($fieldsets) ? [] : explode(',', $fieldsets))
            ->all();

        return $this->cachedSparseFields[$key] ?? [];
    }

    /**
     * Determine if a sparse fieldset was provided for the given resource type.
     */
    public function hasSparseFieldset(string $key): bool
    {
        if (is_null($this->cachedSparseFields)) {
            $this->sparseFields($key);
        }

        return array_key_exists($key, $this->cachedSparseFields);
    }

    /**
     * Get the request's included relationships.
     */
    public function sparseIncluded(?string $key = null): ?array
    {
        if (is_null($this->cachedSparseIncluded)) {
            $included = is_string($included = $this->input('include')) ? $included : '';

            $this->cachedSparseIncluded = (new Collection(empty($included) ? [] : explode(',', $included)))
                ->transform(function ($item): array {
                    $with = null;

                    if (str_contains($item, '.')) {
                        [$relation, $with] = explode('.', $item, 2);
                    } else {
                        $relation = $item;
                    }

                    return ['relation' => $relation, 'with' => $with];
                })->mapToGroups(fn ($item): array => [$item['relation'] => $item['with']])
                ->toArray();
        }

        if (is_null($key)) {
            return array_keys($this->cachedSparseIncluded);
        }

        return transform($this->cachedSparseIncluded[$key] ?? null, function ($value) {
            return Collection::wrap($value)
                ->transform(function ($item) {
                    if (! is_string($item) || $item === '') {
                        return null;
                    }

                    $item = implode('.', Arr::take(explode('.', $item), max(0, JsonApiResource::$maxRelationshipDepth - 1)));

                    return ! empty($item) ? $item : null;
                })->filter()->all();
        }) ?? [];
    }

    /**
     * Get the resource of the related model, creating it the first time the model is related to.
     *
     * @internal
     */
    public function relatedResource(Model $model, string $key, Closure $callback): JsonResource
    {
        $this->cachedRelatedResources ??= new WeakMap;

        $this->cachedRelatedResources[$model] ??= [];

        return $this->cachedRelatedResources[$model][$key] ??= $callback();
    }
}
