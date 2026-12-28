<?php

namespace Illuminate\Tests\Integration\Database;

use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PDOException;
use WeakReference;

class EloquentTransactionRollBackTest extends DatabaseTestCase
{
    protected function afterRefreshingDatabase()
    {
        Schema::create('rollback_posts', function (Blueprint $table) {
            $table->increments('id');
            $table->string('title')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('rollback_tags', function (Blueprint $table) {
            $table->increments('id');
        });

        Schema::create('rollback_post_tag', function (Blueprint $table) {
            $table->integer('post_id');
            $table->integer('tag_id');
        });
    }

    public function testUpdateIsWrittenAgainWhenTheTransactionIsRetried()
    {
        $post = RollBackPost::create(['title' => 'old']);
        $post->title = 'new';

        $this->assertSame(2, $this->retryOnce(fn () => $post->save()));

        $this->assertSame('new', $post->fresh()->title);
        $this->assertFalse($post->isDirty());
        $this->assertTrue($post->wasChanged('title'));
    }

    public function testInsertIsWrittenAgainWhenTheTransactionIsRetried()
    {
        $post = new RollBackPost(['title' => 'new']);

        $this->retryOnce(fn () => $post->save());

        $this->assertSame(1, RollBackPost::count());
        $this->assertSame('new', $post->fresh()->title);
        $this->assertTrue($post->wasRecentlyCreated);
    }

    public function testDeletesAreExecutedAgainWhenTheTransactionIsRetried()
    {
        [$trashed, $deleted] = [RollBackPost::create(), RollBackPost::create()];

        $this->retryOnce(function () use ($trashed, $deleted) {
            $trashed->delete();
            $deleted->forceDelete();
        });

        $this->assertSoftDeleted($trashed);
        $this->assertModelMissing($deleted);
        $this->assertFalse($deleted->exists);
    }

    public function testInsertedModelMayBeSavedAgainAfterRollBack()
    {
        $post = new RollBackPost(['title' => 'new']);

        $this->rollBack(fn () => $post->save());

        $this->assertFalse($post->exists);
        $this->assertFalse($post->wasRecentlyCreated);
        $this->assertNotNull($post->id);

        $post->save();

        $this->assertModelExists($post);
    }

    public function testRolledBackKeyIsNotInsertedAgain()
    {
        $post = new RollBackPost(['title' => 'new']);

        $this->rollBack(fn () => $post->save());

        $rolledBackId = $post->id;

        DB::enableQueryLog();
        $post->save();
        $insert = DB::getQueryLog()[0];

        $this->assertStringStartsWith('insert', $insert['query']);
        $this->assertNotContains($rolledBackId, $insert['bindings']);
        $this->assertSame('new', RollBackPost::find($post->id)->title);
    }

    public function testRolledBackKeyMayBeUsedByAnotherModel()
    {
        $post = new RollBackPost(['title' => 'new']);

        $this->rollBack(fn () => $post->save());

        $other = RollBackPost::create(['title' => 'other']);
        $post->save();

        $this->assertNotSame($other->id, $post->id);
        $this->assertSame(2, RollBackPost::count());
    }

    public function testAttributesAreNotChangedByRollBack()
    {
        $post = RollBackPost::create(['title' => 'old']);

        $this->rollBack(function () use ($post) {
            $post->update(['title' => 'first']);
            $post->update(['title' => 'second']);
            $post->updated_at = '2030-01-01 00:00:00';
        });

        $this->assertSame('second', $post->title);
        $this->assertSame('2030-01-01 00:00:00', $post->updated_at->toDateTimeString());
        $this->assertSame('old', $post->getOriginal('title'));
        $this->assertTrue($post->isDirty('title'));
        $this->assertFalse($post->wasChanged());
    }

    public function testCommittedSiblingSavepointsAreRevertedWithTheOuterTransaction()
    {
        $post = RollBackPost::create(['title' => 'old']);

        $this->rollBack(function () use ($post) {
            DB::transaction(fn () => $post->update(['title' => 'first']));
            DB::transaction(fn () => $post->update(['title' => 'second']));
        });

        $this->assertSame('old', $post->getOriginal('title'));
    }

    public function testOnlyTheRolledBackSavepointIsReverted()
    {
        $post = RollBackPost::create(['title' => 'old']);

        DB::transaction(function () use ($post) {
            $post->update(['title' => 'outer']);

            $this->rollBack(fn () => $post->update(['title' => 'inner']));

            $this->assertSame('outer', $post->getOriginal('title'));
        });

        $this->assertSame('outer', $post->getOriginal('title'));
        $this->assertSame('outer', $post->fresh()->title);
    }

    public function testRollingBackSeveralLevelsAtOnceRestoresTheOutermostState()
    {
        $post = RollBackPost::create(['title' => 'old']);
        $level = DB::transactionLevel();

        DB::beginTransaction();
        $post->update(['title' => 'outer']);
        DB::beginTransaction();
        $post->update(['title' => 'inner']);
        DB::rollBack($level);

        $this->assertSame('old', $post->getOriginal('title'));
    }

    public function testCommittedStateIsNotRevertedByALaterRollBack()
    {
        $post = RollBackPost::create(['title' => 'old']);

        DB::transaction(fn () => $post->update(['title' => 'new']));
        $this->rollBack(fn () => null);

        $this->assertSame('new', $post->getOriginal('title'));
        $this->assertTrue($post->wasChanged('title'));
    }

    public function testModelsAreRestoredBeforeRollBackCallbacksAreExecuted()
    {
        $post = new RollBackPost;
        $exists = null;

        $this->rollBack(function () use ($post, &$exists) {
            DB::afterRollBack(function () use ($post, &$exists) {
                $exists = $post->exists;
            });

            $post->save();
        });

        $this->assertFalse($exists);
    }

    public function testPivotDeletedWithoutKeyExistsAgainAfterRollBack()
    {
        $post = RollBackPost::create();
        $post->tags()->attach(RollBackTag::create());
        $pivot = $post->tags()->first()->pivot;

        $this->rollBack(fn () => $pivot->delete());

        $this->assertTrue($pivot->exists);
    }

    public function testTransactionDoesNotKeepSavedModelsInMemory()
    {
        DB::transaction(function () {
            $post = RollBackPost::create();
            $reference = WeakReference::create($post);

            unset($post);
            gc_collect_cycles();

            $this->assertNull($reference->get());
        });
    }

    protected function rollBack($callback)
    {
        try {
            DB::transaction(function () use ($callback) {
                $callback();

                throw new Exception('Roll back');
            });
        } catch (Exception $e) {
            $this->assertSame('Roll back', $e->getMessage());
        }
    }

    protected function retryOnce($callback)
    {
        $attempts = 0;

        DB::transaction(function () use ($callback, &$attempts) {
            $callback();

            if (++$attempts === 1) {
                throw new PDOException('Deadlock found when trying to get lock');
            }
        }, 2);

        return $attempts;
    }
}

class RollBackPost extends Model
{
    use SoftDeletes;

    protected $table = 'rollback_posts';

    protected $guarded = [];

    public function tags()
    {
        return $this->belongsToMany(RollBackTag::class, 'rollback_post_tag', 'post_id', 'tag_id');
    }
}

class RollBackTag extends Model
{
    public $timestamps = false;

    protected $table = 'rollback_tags';
}
