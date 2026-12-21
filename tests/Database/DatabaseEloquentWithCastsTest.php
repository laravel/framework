<?php

namespace Illuminate\Tests\Database;

use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Database\Eloquent\MissingAttributeException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Model as Eloquent;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

final class DatabaseEloquentWithCastsTest extends TestCase
{
    protected function setUp(): void
    {
        $db = new DB;

        $db->addConnection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);

        $db->bootEloquent();
        $db->setAsGlobal();

        $this->createSchema();
    }

    protected function createSchema(): void
    {
        $this->schema()->create('times', function ($table): void {
            $table->increments('id');
            $table->time('time');
            $table->timestamps();
        });

        $this->schema()->create('unique_times', function ($table): void {
            $table->increments('id');
            $table->time('time')->unique();
            $table->timestamps();
        });

        $this->schema()->create('with_casts_users', function ($table): void {
            $table->increments('id');
            $table->timestamps();
        });

        $this->schema()->create('with_casts_transactions', function ($table): void {
            $table->increments('id');
            $table->unsignedInteger('with_casts_user_id');
            $table->text('data');
            $table->timestamps();
        });
    }

    public function testWithFirstOrNew(): void
    {
        $time1 = Time::query()->withCasts(['time' => 'string'])
            ->firstOrNew(['time' => '07:30']);

        Time::query()->insert(['time' => '07:30']);

        $time2 = Time::query()->withCasts(['time' => 'string'])
            ->firstOrNew(['time' => '07:30']);

        $this->assertSame('07:30', $time1->time);
        $this->assertSame($time1->time, $time2->time);
    }

    public function testWithFirstOrCreate(): void
    {
        $time1 = Time::query()->withCasts(['time' => 'string'])
            ->firstOrCreate(['time' => '07:30']);

        $time2 = Time::query()->withCasts(['time' => 'string'])
            ->firstOrCreate(['time' => '07:30']);

        $this->assertSame($time1->id, $time2->id);
    }

    public function testWithCreateOrFirst(): void
    {
        $time1 = UniqueTime::query()->withCasts(['time' => 'string'])
            ->createOrFirst(['time' => '07:30']);

        $time2 = UniqueTime::query()->withCasts(['time' => 'string'])
            ->createOrFirst(['time' => '07:30']);

        $this->assertSame($time1->id, $time2->id);
    }

    public function testWithCastsOnClonedQueryDoesNotAffectOriginalQuery(): void
    {
        Time::create(['time' => '07:30']);

        $query = Time::query();

        $this->assertIsString($query->clone()->withCasts(['time' => 'string'])->first()->time);
        $this->assertInstanceOf(Carbon::class, $query->first()->time);
    }

    public function testWithCastsOnRelationIsAppliedWhenCreatingRelatedModels(): void
    {
        $user = WithCastsUser::create();

        $transaction = $user->transactions()
            ->withCasts(['data' => 'array'])
            ->create(['data' => ['ip' => '127.0.0.1']]);

        $this->assertSame(['ip' => '127.0.0.1'], $transaction->data);
        $this->assertSame('{"ip":"127.0.0.1"}', $transaction->fresh()->getRawOriginal('data'));
    }

    public function testWithCastsOnRelationIsAppliedWhenQueryingRelatedModels(): void
    {
        $user = WithCastsUser::create();
        $user->transactions()->create(['data' => '{"ip":"127.0.0.1"}']);

        $this->assertSame(['ip' => '127.0.0.1'], $user->transactions()->withCasts(['data' => 'array'])->first()->data);
        $this->assertIsString($user->transactions()->first()->data);
    }

    public function testThrowsExceptionIfCastableAttributeWasNotRetrievedAndPreventMissingAttributesIsEnabled(): void
    {
        Time::create(['time' => Carbon::now()]);
        $originalMode = Model::preventsAccessingMissingAttributes();
        Model::preventAccessingMissingAttributes();

        $this->expectException(MissingAttributeException::class);
        try {
            $time = Time::query()->select('id')->first();
            $this->assertNull($time->time);
        } finally {
            Model::preventAccessingMissingAttributes($originalMode);
        }
    }

    /**
     * Get a database connection instance.
     *
     * @return \Illuminate\Database\Connection
     */
    protected function connection()
    {
        return Eloquent::getConnectionResolver()->connection();
    }

    /**
     * Get a schema builder instance.
     *
     * @return \Illuminate\Database\Schema\Builder
     */
    protected function schema()
    {
        return $this->connection()->getSchemaBuilder();
    }
}

class Time extends Eloquent
{
    protected $guarded = [];

    protected $casts = [
        'time' => 'datetime',
    ];
}

class UniqueTime extends Eloquent
{
    protected $guarded = [];

    protected $casts = [
        'time' => 'datetime',
    ];
}

class WithCastsUser extends Eloquent
{
    protected $guarded = [];

    public function transactions()
    {
        return $this->hasMany(WithCastsTransaction::class);
    }
}

class WithCastsTransaction extends Eloquent
{
    protected $guarded = [];
}
