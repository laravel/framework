<?php

namespace Illuminate\Tests\Database;

use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Tests\Database\Fixtures\Models\EloquentResourceCollectionTestModel;
use Illuminate\Tests\Database\Fixtures\Models\EloquentResourceTestResourceModelWithInheritedUseResourceAttribute;
use Illuminate\Tests\Database\Fixtures\Models\EloquentResourceTestResourceModelWithUseResourceAttribute;
use Illuminate\Tests\Database\Fixtures\Models\EloquentResourceTestResourceModelWithUseResourceCollectionAttribute;
use Illuminate\Tests\Database\Fixtures\Resources\EloquentResourceCollectionTestResource;
use Illuminate\Tests\Database\Fixtures\Resources\EloquentResourceTestJsonResource;
use Illuminate\Tests\Database\Fixtures\Resources\EloquentResourceTestJsonResourceCollection;
use LogicException;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

class DatabaseEloquentResourceCollectionTest extends TestCase
{
    public function testItCanTransformToExplicitResource(): void
    {
        $collection = new Collection([
            new EloquentResourceCollectionTestModel(),
        ]);

        $resource = $collection->toResourceCollection(EloquentResourceCollectionTestResource::class);

        $this->assertInstanceOf(JsonResource::class, $resource);
    }

    public function testItThrowsExceptionWhenResourceCannotBeFound(): void
    {
        $this->expectExceptionObject(new LogicException('Failed to find resource class for model [Illuminate\Tests\Database\Fixtures\Models\EloquentResourceCollectionTestModel].'));

        $collection = new Collection([
            new EloquentResourceCollectionTestModel(),
        ]);
        $collection->toResourceCollection();
    }

    #[RunInSeparateProcess]
    public function testItCanGuessResourceWhenNotProvided(): void
    {
        $collection = new Collection([
            new EloquentResourceCollectionTestModel(),
        ]);

        class_alias(EloquentResourceCollectionTestResource::class, 'Illuminate\Tests\Database\Fixtures\Http\Resources\EloquentResourceCollectionTestModelResource');

        $resource = $collection->toResourceCollection();

        $this->assertInstanceOf(JsonResource::class, $resource);
    }

    public function testItCanTransformToResourceViaUseResourceAttribute(): void
    {
        $collection = new Collection([
            new EloquentResourceTestResourceModelWithUseResourceCollectionAttribute(),
        ]);

        $resource = $collection->toResourceCollection();

        $this->assertInstanceOf(EloquentResourceTestJsonResourceCollection::class, $resource);
    }

    public function testItCanTransformToResourceViaUseResourceCollectionAttribute(): void
    {
        $collection = new Collection([
            new EloquentResourceTestResourceModelWithUseResourceAttribute(),
        ]);

        $resource = $collection->toResourceCollection();

        $this->assertInstanceOf(AnonymousResourceCollection::class, $resource);
        $this->assertInstanceOf(EloquentResourceTestJsonResource::class, $resource[0]);
    }

    public function testItCanGuessResourceForCollectionWithoutZeroKey(): void
    {
        $first = new EloquentResourceTestResourceModelWithUseResourceAttribute();
        $second = new EloquentResourceTestResourceModelWithUseResourceAttribute();

        $filtered = (new Collection([$first, $second]))->filter(fn ($model): bool => $model === $second);
        $resource = $filtered->toResourceCollection();

        $this->assertInstanceOf(AnonymousResourceCollection::class, $resource);
        $this->assertCount(1, $resource->collection);

        $keyed = (new Collection([$first, $second]))->keyBy(fn ($model): int => spl_object_id($model));
        $resource = $keyed->toResourceCollection();

        $this->assertInstanceOf(AnonymousResourceCollection::class, $resource);
        $this->assertCount(2, $resource->collection);
    }

    #[RunInSeparateProcess]
    public function testGuessedResourceTakesPrecedenceOverInheritedUseResourceAttribute(): void
    {
        class_alias(EloquentResourceCollectionTestResource::class, 'Illuminate\Tests\Database\Fixtures\Http\Resources\EloquentResourceTestResourceModelWithInheritedUseResourceAttributeResource');

        $model = new EloquentResourceTestResourceModelWithInheritedUseResourceAttribute();

        $resource = (new Collection([$model]))->toResourceCollection();

        $this->assertInstanceOf(AnonymousResourceCollection::class, $resource);
        $this->assertSame(EloquentResourceCollectionTestResource::class, $resource[0]::class);
        $this->assertSame($model, $resource[0]->resource);
    }

    public function testItCanTransformToResourceViaInheritedUseResourceAttribute(): void
    {
        $model = new class extends EloquentResourceTestResourceModelWithUseResourceAttribute
        {
        };

        $resource = (new Collection([$model]))->toResourceCollection();

        $this->assertInstanceOf(AnonymousResourceCollection::class, $resource);
        $this->assertInstanceOf(EloquentResourceTestJsonResource::class, $resource[0]);
        $this->assertSame($model, $resource[0]->resource);
    }

    public function testItCanOverrideInheritedUseResourceAttribute(): void
    {
        $model = new #[UseResource(JsonResource::class)] class extends EloquentResourceTestResourceModelWithUseResourceAttribute
        {
        };

        $resource = (new Collection([$model]))->toResourceCollection();

        $this->assertSame(JsonResource::class, $resource[0]::class);
        $this->assertSame($model, $resource[0]->resource);
    }

}
