<?php

namespace Illuminate\Tests\Integration\Database;

use Closure;
use Exception;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Database\Eloquent\Attributes\Transactional;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphPivot;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;

class EloquentTransactionalModelTest extends DatabaseTestCase
{
    protected function afterRefreshingDatabase()
    {
        Schema::create('transactional_posts', function (Blueprint $table) {
            $table->increments('id');
            $table->string('title');
            $table->integer('views')->default(0);
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('transactional_pivots', function (Blueprint $table) {
            $table->integer('post_id');
            $table->integer('tag_id');
        });

        Schema::create('transactional_morph_pivots', function (Blueprint $table) {
            $table->integer('taggable_id');
            $table->string('taggable_type');
            $table->integer('tag_id');
        });

        Schema::create('transactional_audits', function (Blueprint $table) {
            $table->increments('id');
            $table->string('event');
        });
    }

    protected function setUp(): void
    {
        parent::setUp();

        TransactionalModelRecorder::reset();
        TransactionalPostWithOverrides::$calls = ['save' => 0, 'delete' => 0];
    }

    #[DataProvider('operations')]
    public function testOperationsAreRolledBackWhenAListenerFails(string $model, string $event, Closure $operation)
    {
        if ($this->dataName() === 'saveOrIgnore' && ! in_array($this->driver, ['sqlite', 'pgsql'])) {
            $this->markTestSkipped('This database engine does not support insert or ignore with returning.');
        }

        $post = TransactionalSoftDeletingPost::create(['title' => 'Foo']);
        $post->setRelation('child', TransactionalPost::create(['title' => 'Child']));
        $trashed = tap(TransactionalSoftDeletingPost::create(['title' => 'Trashed']))->delete();
        DB::table('transactional_pivots')->insert(['post_id' => 1, 'tag_id' => 2]);
        DB::table('transactional_morph_pivots')->insert(['taggable_id' => 1, 'taggable_type' => 'post', 'tag_id' => 2]);

        $before = $this->snapshot();

        $this->listen($model, [$event]);
        TransactionalModelRecorder::$failOn = $event;

        $this->assertThrows(fn () => $operation($post, $trashed), TransactionalListenerException::class);

        $this->assertEquals($before, $this->snapshot());
        $this->assertDatabaseCount('transactional_audits', 0);
    }

    public static function operations(): array
    {
        return [
            'create' => [TransactionalSoftDeletingPost::class, 'created', fn () => TransactionalSoftDeletingPost::create(['title' => 'Bar'])],
            'saveOrIgnore' => [TransactionalSoftDeletingPost::class, 'saved', fn () => (new TransactionalSoftDeletingPost(['title' => 'Bar']))->saveOrIgnore()],
            'update' => [TransactionalSoftDeletingPost::class, 'updated', fn ($post) => $post->update(['title' => 'Bar'])],
            'increment' => [TransactionalSoftDeletingPost::class, 'updated', fn ($post) => $post->increment('views')],
            'incrementEach' => [TransactionalSoftDeletingPost::class, 'updated', fn ($post) => $post->incrementEach(['views' => 2])],
            'push' => [TransactionalPost::class, 'updated', function ($post) {
                $post->title = 'Bar';
                $post->child->title = 'Baz';

                return $post->push();
            }],
            'delete' => [TransactionalSoftDeletingPost::class, 'deleted', fn ($post) => $post->delete()],
            'restore' => [TransactionalSoftDeletingPost::class, 'restored', fn ($post, $trashed) => $trashed->restore()],
            'forceDelete' => [TransactionalSoftDeletingPost::class, 'forceDeleted', fn ($post) => $post->forceDelete()],
            'pivot delete' => [TransactionalPivot::class, 'deleted', fn () => tap((new TransactionalPivot)
                ->setRawAttributes(['post_id' => 1, 'tag_id' => 2], true)
                ->setPivotKeys('post_id', 'tag_id'), fn ($pivot) => $pivot->exists = true)->delete()],
            'morph pivot delete' => [TransactionalMorphPivot::class, 'deleted', fn () => tap((new TransactionalMorphPivot)
                ->setRawAttributes(['taggable_id' => 1, 'taggable_type' => 'post', 'tag_id' => 2], true)
                ->setPivotKeys('taggable_id', 'tag_id')
                ->setMorphType('taggable_type')
                ->setMorphClass('post'), fn ($pivot) => $pivot->exists = true)->delete()],
        ];
    }

    public function testModelsWithoutTheAttributeAreNotWrapped()
    {
        $transactions = $this->countTransactions();

        $post = NonTransactionalPost::create(['title' => 'Foo']);
        $post->update(['title' => 'Bar']);
        $post->delete();

        $this->assertSame(0, $transactions->count);
    }

    public function testOperationsAreAlwaysWrapped()
    {
        $transactions = $this->countTransactions();

        $post = TransactionalPost::create(['title' => 'Foo']);
        $post->increment('views');
        $post->saveQuietly();
        $post->deleteQuietly();

        $this->assertSame(4, $transactions->count);
    }

    public function testTheAttributeIsInherited()
    {
        $transactions = $this->countTransactions();

        TransactionalChildPost::create(['title' => 'Foo']);
        TransactionalPostUsingTrait::create(['title' => 'Foo']);

        $this->assertSame(2, $transactions->count);
    }

    public function testModelsCanOptInWithTheProperty()
    {
        $transactions = $this->countTransactions();

        TransactionalPostUsingProperty::create(['title' => 'Foo'])->delete();

        $this->assertSame(2, $transactions->count);
    }

    public function testNestedOperationsUseSavepoints()
    {
        $post = tap(TransactionalSoftDeletingPost::create(['title' => 'Foo']))->delete();

        $this->listen(TransactionalSoftDeletingPost::class, ['restoring', 'saving', 'forceDeleting', 'deleting']);

        DB::transaction(function () use ($post) {
            $post->restore();
            $post->forceDelete();
        });

        $this->assertSame([
            'restoring' => 2, 'saving' => 3, 'forceDeleting' => 2, 'deleting' => 3,
        ], TransactionalModelRecorder::$levels);
    }

    public function testCancellingTheOperationLeavesNoTransactionOpen()
    {
        $this->listen(TransactionalPost::class, ['deleting']);

        $post = TransactionalPost::create(['title' => 'Foo']);
        TransactionalModelRecorder::$cancelOn = 'deleting';

        $this->assertFalse($post->delete());
        $this->assertSame(0, DB::transactionLevel());
    }

    public function testAfterCommitObserversRunOnlyOnceCommitted()
    {
        TransactionalPost::observe(TransactionalModelAfterCommitObserver::class);

        TransactionalPost::create(['title' => 'Foo'])->delete();

        $this->assertSame(['deleting' => 1, 'deleted' => 0], TransactionalModelRecorder::$levels);

        TransactionalModelRecorder::reset();
        $this->listen(TransactionalPost::class, ['deleted']);
        TransactionalModelRecorder::$failOn = 'deleted';

        $this->assertThrows(fn () => TransactionalPost::create(['title' => 'Foo'])->delete(), TransactionalListenerException::class);

        $this->assertSame(['deleting' => 1, 'deleted' => 1], TransactionalModelRecorder::$levels);
    }

    public function testOverriddenPersistenceMethodsRunOnce()
    {
        $post = TransactionalPostWithOverrides::create(['title' => 'Foo']);
        $post->update(['title' => 'Bar']);
        $post->delete();

        $this->assertSame(['save' => 2, 'delete' => 1], TransactionalPostWithOverrides::$calls);
    }

    protected function listen(string $model, array $events): void
    {
        foreach ($events as $event) {
            $model::{$event}(fn () => TransactionalModelRecorder::record($event));
        }
    }

    protected function countTransactions(): object
    {
        $counter = new class
        {
            public int $count = 0;
        };

        Event::listen(TransactionBeginning::class, fn () => $counter->count++);

        return $counter;
    }

    protected function snapshot(): array
    {
        return collect(['transactional_posts', 'transactional_pivots', 'transactional_morph_pivots'])
            ->mapWithKeys(fn ($table) => [$table => DB::table($table)->get()->all()])
            ->all();
    }
}

#[Transactional]
class TransactionalPost extends Model
{
    protected $table = 'transactional_posts';

    protected $guarded = [];
}

class TransactionalChildPost extends TransactionalPost
{
    //
}

class TransactionalPostWithOverrides extends TransactionalPost
{
    public static array $calls = ['save' => 0, 'delete' => 0];

    public function save(array $options = [])
    {
        static::$calls['save']++;

        return parent::save($options);
    }

    public function delete()
    {
        static::$calls['delete']++;

        return parent::delete();
    }
}

class TransactionalPostUsingProperty extends Model
{
    protected $table = 'transactional_posts';

    protected $guarded = [];

    protected bool $transactional = true;
}

class NonTransactionalPost extends Model
{
    protected $table = 'transactional_posts';

    protected $guarded = [];
}

#[Transactional]
class TransactionalSoftDeletingPost extends Model
{
    use SoftDeletes;

    protected $table = 'transactional_posts';

    protected $guarded = [];
}

#[Transactional]
class TransactionalPivot extends Pivot
{
    protected $table = 'transactional_pivots';
}

#[Transactional]
class TransactionalMorphPivot extends MorphPivot
{
    protected $table = 'transactional_morph_pivots';
}

#[Transactional]
trait TransactionalPersistence
{
    //
}

class TransactionalPostUsingTrait extends Model
{
    use TransactionalPersistence;

    protected $table = 'transactional_posts';

    protected $guarded = [];
}

class TransactionalModelRecorder
{
    public static array $levels = [];

    public static ?string $failOn = null;

    public static ?string $cancelOn = null;

    public static function reset(): void
    {
        static::$levels = [];
        static::$failOn = null;
        static::$cancelOn = null;
    }

    public static function record(string $event): ?bool
    {
        static::$levels[$event] = DB::transactionLevel();

        DB::table('transactional_audits')->insert(['event' => $event]);

        if (static::$failOn === $event) {
            throw new TransactionalListenerException("Listener failed on [{$event}].");
        }

        return static::$cancelOn === $event ? false : null;
    }
}

class TransactionalListenerException extends Exception
{
    //
}

class TransactionalModelAfterCommitObserver implements ShouldHandleEventsAfterCommit
{
    public function deleting($model)
    {
        TransactionalModelRecorder::$levels['deleting'] = DB::transactionLevel();
    }

    public function deleted($model)
    {
        TransactionalModelRecorder::$levels['deleted'] = DB::transactionLevel();
    }
}
