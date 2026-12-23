<?php

namespace Illuminate\Tests\Http\Resources\JsonApi;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;
use Illuminate\Http\Resources\JsonApi\RelationResolver;
use PHPUnit\Framework\TestCase;

final class RelationResolverTest extends TestCase
{
    public function testResolvesClosureReturningResourceCollection(): void
    {
        $first = new RelationResolverTestModel(['id' => 1]);
        $second = new RelationResolverTestModel(['id' => 2]);

        $resolver = new RelationResolver('comments', fn () => RelationResolverTestResource::collection([$first, $second]));

        $resolved = $resolver->handle(new RelationResolverTestModel);

        $this->assertInstanceOf(EloquentCollection::class, $resolved);
        $this->assertSame([$first, $second], $resolved->all());
        $this->assertSame(RelationResolverTestResource::class, $resolver->resourceClass());
    }

    public function testResolvesClosureReturningSingleResource(): void
    {
        $model = new RelationResolverTestModel(['id' => 1]);

        $resolver = new RelationResolver('author', fn (): RelationResolverTestResource => new RelationResolverTestResource($model));

        $resolved = $resolver->handle(new RelationResolverTestModel);

        $this->assertSame($model, $resolved);
        $this->assertSame(RelationResolverTestResource::class, $resolver->resourceClass());
    }

    public function testResolvesClosureReturningRawModels(): void
    {
        $model = new RelationResolverTestModel(['id' => 1]);

        $resolver = new RelationResolver('comments', fn (): EloquentCollection => new EloquentCollection([$model]));

        $resolved = $resolver->handle(new RelationResolverTestModel);

        $this->assertInstanceOf(EloquentCollection::class, $resolved);
        $this->assertSame([$model], $resolved->all());
        $this->assertNull($resolver->resourceClass());
    }

    public function testResolvesClosureReturningNull(): void
    {
        $resolver = new RelationResolver('author', fn (): null => null);

        $this->assertNull($resolver->handle(new RelationResolverTestModel));
        $this->assertNull($resolver->resourceClass());
    }
}

class RelationResolverTestModel extends Model
{
    protected $guarded = [];
}

class RelationResolverTestResource extends JsonApiResource
{
    //
}
