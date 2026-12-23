<?php

namespace Illuminate\Tests\Database;

use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\SQLiteConnection;
use Illuminate\Support\Carbon;
use PDO;
use PHPUnit\Framework\TestCase;

final class DatabaseEloquentRelationTest extends TestCase
{
    public function testGetKeysSortsUniqueIntegerKeysAndPreservesTheirFirstPositions(): void
    {
        $model = new EloquentRelationResetModelStub;
        $builder = (new Builder($this->newConnection()->query()))->setModel($model);
        $relation = new EloquentRelationStub($builder, $model);

        $models = array_map(fn ($id) => $model->newFromBuilder(['id' => $id]), [
            10 => PHP_INT_MAX, 20 => 0, 30 => PHP_INT_MAX, 40 => -1, 50 => PHP_INT_MAX - 1,
        ]);

        $this->assertSame([3 => -1, 1 => 0, 4 => PHP_INT_MAX - 1, 0 => PHP_INT_MAX], $relation->getKeys($models));
    }

    public function testGetKeysDistinguishesMixedLocalKeyTypes(): void
    {
        $model = new EloquentRelationResetModelStub;
        $builder = (new Builder($this->newConnection()->query()))->setModel($model);
        $relation = new EloquentRelationStub($builder, $model);

        $models = array_map(fn (int|string|null $code) => $model->newFromBuilder(['code' => $code]), [2, '2', '02', 1, null, 2, '2']);

        $this->assertSame([4 => null, 3 => 1, 0 => 2, 1 => '2', 2 => '02'], $relation->getKeys($models, 'code'));
    }

    public function testSetRelationFail(): void
    {
        $parent = new EloquentRelationResetModelStub;
        $relation = new EloquentRelationResetModelStub;
        $parent->setRelation('test', $relation);
        $parent->setRelation('foo', 'bar');
        $this->assertArrayNotHasKey('foo', $parent->toArray());
    }

    public function testUnsetExistingRelation(): void
    {
        $parent = new EloquentRelationResetModelStub;
        $relation = new EloquentRelationResetModelStub;
        $parent->setRelation('foo', $relation);
        $parent->unsetRelation('foo');
        $this->assertFalse($parent->relationLoaded('foo'));
    }

    public function testTouchMethodUpdatesRelatedTimestamps(): void
    {
        $connection = $this->newConnection();
        $relation = $this->newHasOne($connection, new EloquentNoTouchingModelStub, new EloquentNoTouchingModelStub);

        $relation->touch();

        $this->assertSame('2023-01-01 00:00:00', $this->updatedAt($connection, 'table'));
    }

    public function testCanDisableParentTouchingForAllModels(): void
    {
        $connection = $this->newConnection();
        $related = new EloquentNoTouchingModelStub;

        $this->assertFalse($related::isIgnoringTouch());

        Model::withoutTouching(function () use ($connection, $related): void {
            $this->assertTrue($related::isIgnoringTouch());

            $this->newHasOne($connection, $related, new EloquentNoTouchingModelStub)->touch();
        });

        $this->assertNull($this->updatedAt($connection, 'table'));
        $this->assertFalse($related::isIgnoringTouch());
    }

    public function testCanDisableTouchingForSpecificModel(): void
    {
        $connection = $this->newConnection();
        $related = new EloquentNoTouchingModelStub;
        $anotherRelated = new EloquentNoTouchingAnotherModelStub;

        $this->assertFalse($related::isIgnoringTouch());
        $this->assertFalse($anotherRelated::isIgnoringTouch());

        EloquentNoTouchingModelStub::withoutTouching(function () use ($connection, $related, $anotherRelated): void {
            $this->assertTrue($related::isIgnoringTouch());
            $this->assertFalse($anotherRelated::isIgnoringTouch());

            $this->newHasOne($connection, $related, new EloquentNoTouchingModelStub)->touch();
            $this->newHasOne($connection, $anotherRelated, new EloquentNoTouchingAnotherModelStub)->touch();
        });

        $this->assertNull($this->updatedAt($connection, 'table'));
        $this->assertSame('2023-01-01 00:00:00', $this->updatedAt($connection, 'another_table'));
        $this->assertFalse($related::isIgnoringTouch());
        $this->assertFalse($anotherRelated::isIgnoringTouch());
    }

    public function testParentModelIsNotTouchedWhenChildModelIsIgnored(): void
    {
        $connection = $this->newConnection();
        $related = new EloquentNoTouchingModelStub;
        $relatedChild = new EloquentNoTouchingChildModelStub;

        $this->assertFalse($related::isIgnoringTouch());
        $this->assertFalse($relatedChild::isIgnoringTouch());

        EloquentNoTouchingModelStub::withoutTouching(function () use ($connection, $related, $relatedChild): void {
            $this->assertTrue($related::isIgnoringTouch());
            $this->assertTrue($relatedChild::isIgnoringTouch());

            $this->newHasOne($connection, $related, new EloquentNoTouchingModelStub)->touch();
            $this->newHasOne($connection, $relatedChild, new EloquentNoTouchingChildModelStub)->touch();
        });

        $this->assertNull($this->updatedAt($connection, 'table'));
        $this->assertFalse($related::isIgnoringTouch());
        $this->assertFalse($relatedChild::isIgnoringTouch());
    }

    public function testIgnoredModelsStateIsResetWhenThereAreExceptions(): void
    {
        $related = new EloquentNoTouchingModelStub;

        $relatedChild = new EloquentNoTouchingChildModelStub;

        $this->assertFalse($related::isIgnoringTouch());
        $this->assertFalse($relatedChild::isIgnoringTouch());

        try {
            EloquentNoTouchingModelStub::withoutTouching(function () use ($related, $relatedChild): never {
                $this->assertTrue($related::isIgnoringTouch());
                $this->assertTrue($relatedChild::isIgnoringTouch());

                throw new Exception;
            });

            $this->fail('Exception was not thrown');
        } catch (Exception) {
            // Does nothing.
        }

        $this->assertFalse($related::isIgnoringTouch());
        $this->assertFalse($relatedChild::isIgnoringTouch());
    }

    public function testSettingMorphMapWithNumericArrayUsesTheTableNames(): void
    {
        Relation::morphMap([EloquentRelationResetModelStub::class]);

        $this->assertEquals([
            'reset' => EloquentRelationResetModelStub::class,
        ], Relation::morphMap());

        Relation::morphMap([], false);
    }

    public function testSettingMorphMapWithNumericKeys(): void
    {
        Relation::morphMap([1 => 'App\User']);

        $this->assertEquals([
            1 => 'App\User',
        ], Relation::morphMap());

        Relation::morphMap([], false);
    }

    public function testGetMorphedModel(): void
    {
        Relation::morphMap(['user' => 'App\User', 1 => 'App\Team']);

        $this->assertSame('App\User', Relation::getMorphedModel('user'));
        $this->assertSame('App\Team', Relation::getMorphedModel(1));
        $this->assertNull(Relation::getMorphedModel('does_not_exist'));
        $this->assertNull(Relation::getMorphedModel(null));

        Relation::morphMap([], false);
    }

    public function testGetMorphAlias(): void
    {
        Relation::morphMap(['user' => 'App\User']);

        $this->assertSame('user', Relation::getMorphAlias('App\User'));
        $this->assertSame('Does\Not\Exist', Relation::getMorphAlias('Does\Not\Exist'));
    }

    public function testWithoutRelations(): void
    {
        $original = new EloquentNoTouchingModelStub;

        $original->setRelation('foo', 'baz');

        $this->assertSame('baz', $original->getRelation('foo'));

        $model = $original->withoutRelations();

        $this->assertInstanceOf(EloquentNoTouchingModelStub::class, $model);
        $this->assertTrue($original->relationLoaded('foo'));
        $this->assertFalse($model->relationLoaded('foo'));

        $model = $original->unsetRelations();

        $this->assertInstanceOf(EloquentNoTouchingModelStub::class, $model);
        $this->assertFalse($original->relationLoaded('foo'));
        $this->assertFalse($model->relationLoaded('foo'));
    }

    public function testWithoutRelation(): void
    {
        $original = new EloquentNoTouchingModelStub;

        $original->setRelation('foo', 'baz');
        $original->setRelation('bar', 'qux');

        $model = $original->withoutRelation('foo');

        $this->assertInstanceOf(EloquentNoTouchingModelStub::class, $model);
        $this->assertNotSame($model, $original);
        $this->assertTrue($original->relationLoaded('foo'));
        $this->assertTrue($original->relationLoaded('bar'));
        $this->assertFalse($model->relationLoaded('foo'));
        $this->assertTrue($model->relationLoaded('bar'));
    }

    public function testWithoutRelationWithArray(): void
    {
        $original = new EloquentNoTouchingModelStub;

        $original->setRelation('foo', 'baz');
        $original->setRelation('bar', 'qux');
        $original->setRelation('bam', 'zap');

        $model = $original->withoutRelation(['foo', 'bar']);

        $this->assertTrue($original->relationLoaded('foo'));
        $this->assertTrue($original->relationLoaded('bar'));
        $this->assertTrue($original->relationLoaded('bam'));
        $this->assertFalse($model->relationLoaded('foo'));
        $this->assertFalse($model->relationLoaded('bar'));
        $this->assertTrue($model->relationLoaded('bam'));
    }

    public function testMacroable(): void
    {
        Relation::macro('foo', function (): string {
            return 'foo';
        });

        $model = new EloquentRelationResetModelStub;
        $builder = (new Builder($this->newConnection()->query()))->setModel($model);
        $relation = new EloquentRelationStub($builder, $model);

        $result = $relation->foo();
        $this->assertSame('foo', $result);
    }

    public function testIsRelationIgnoresAttribute(): void
    {
        $model = new EloquentRelationAndAttributeModelStub;

        $this->assertTrue($model->isRelation('parent'));
        $this->assertFalse($model->isRelation('field'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Relation::morphMap([], false);

        parent::tearDown();
    }

    protected function newConnection(): SQLiteConnection
    {
        Carbon::setTestNow('2023-01-01 00:00:00');

        $pdo = new PDO('sqlite::memory:');
        $pdo->exec('create table "table" ("id" integer primary key, "foreign_key" integer, "updated_at" text)');
        $pdo->exec('create table "another_table" ("id" integer primary key, "foreign_key" integer, "updated_at" text)');
        $pdo->exec('insert into "table" ("id", "foreign_key") values (1, 1)');
        $pdo->exec('insert into "another_table" ("id", "foreign_key") values (1, 2)');

        return new SQLiteConnection($pdo);
    }

    protected function newHasOne(SQLiteConnection $connection, Model $related, Model $parent): HasOne
    {
        $builder = (new Builder($connection->query()))->setModel($related);

        return new HasOne($builder, $parent, 'foreign_key', 'id');
    }

    protected function updatedAt(SQLiteConnection $connection, string $table): ?string
    {
        return $connection->scalar('select "updated_at" from "'.$table.'"');
    }
}

class EloquentRelationResetModelStub extends Model
{
    protected $table = 'reset';

    // Override method call which would normally go through __call()

    public function getQuery()
    {
        return $this->newQuery()->getQuery();
    }
}

class EloquentRelationStub extends Relation
{
    public function getKeys(array $models, $key = null)
    {
        return parent::getKeys($models, $key);
    }

    public function addConstraints(): void
    {
        //
    }

    public function addEagerConstraints(array $models): void
    {
        //
    }

    public function initRelation(array $models, $relation): void
    {
        //
    }

    public function match(array $models, Collection $results, $relation): void
    {
        //
    }

    public function getResults(): void
    {
        //
    }
}

class EloquentNoTouchingModelStub extends Model
{
    protected $table = 'table';
    protected $dateFormat = 'Y-m-d H:i:s';
    protected $attributes = [
        'id' => 1,
    ];
}

class EloquentNoTouchingChildModelStub extends EloquentNoTouchingModelStub
{
    //
}

class EloquentNoTouchingAnotherModelStub extends Model
{
    protected $table = 'another_table';
    protected $dateFormat = 'Y-m-d H:i:s';
    protected $attributes = [
        'id' => 2,
    ];
}

class EloquentRelationAndAttributeModelStub extends Model
{
    protected $table = 'one_more_table';

    public function field(): Attribute
    {
        return new Attribute(
            function ($value) {
                return $value;
            },
            function ($value) {
                return $value;
            },
        );
    }

    public function parent()
    {
        return $this->belongsTo(self::class);
    }
}
